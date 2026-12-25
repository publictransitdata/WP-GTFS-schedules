<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Import;

use PtdGtfsSchedules\Feed\CsvReader;
use PtdGtfsSchedules\Feed\FeedDownloader;
use PtdGtfsSchedules\Feed\FeedFile;
use PtdGtfsSchedules\Feed\FeedFormat;
use PtdGtfsSchedules\FeedCache;
use PtdGtfsSchedules\FeedInfo;
use PtdGtfsSchedules\Schema;
use PtdGtfsSchedules\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Imports a feed in steps of a few seconds each. Every step continues where the
 * previous one stopped, so a city-sized feed fits within shared-hosting time limits.
 * Data goes into staging tables and replaces the live ones only when complete.
 */
final class Importer {

	public function __construct(
		private readonly FeedDownloader $downloader = new FeedDownloader(),
	) {}

	public static function seconds_per_step(): int {
		$time_limit = (int) ini_get( 'max_execution_time' );

		return $time_limit > 0 ? max( 5, min( 20, intdiv( $time_limit, 2 ) ) ) : 20;
	}

	public function start( bool $force = false ): ImportState {
		return $this->start_unless_running( ImportState::begin( $force ) );
	}

	/**
	 * @param string $archive A feed .zip that the import may delete once unpacked.
	 * @throws ImportError When another import is still running; the archive is deleted then too.
	 */
	public function start_from_archive( string $archive, bool $force = false ): ImportState {
		$state = $this->start_unless_running( ImportState::begin( $force, $archive ) );

		if ( $state->archive !== $archive ) {
			wp_delete_file( $archive );
			throw new ImportError( esc_html__( 'Another import is running. Try again when it has finished.', 'ptd-gtfs-schedules' ) );
		}

		return $state;
	}

	private function start_unless_running( ImportState $new_import ): ImportState {
		$current = ImportState::load();

		if ( $current->is_running() && ! $current->is_stale() ) {
			return $current;
		}

		if ( $current->is_from_upload() ) {
			wp_delete_file( $current->archive );
		}

		$new_import->save();

		return $new_import;
	}

	public function run_step( int $seconds ): ImportState {
		$state = ImportState::load();

		if ( ! $state->is_running() || ! ImportLock::acquire( $seconds + MINUTE_IN_SECONDS ) ) {
			return $state;
		}

		$deadline = microtime( true ) + $seconds;

		try {
			if ( ImportState::DOWNLOADING === $state->stage ) {
				$this->unpack( $state );
			}

			if ( ImportState::LOADING === $state->stage ) {
				$this->load_until( $deadline, $state );
			}
		} catch ( ImportError $error ) {
			$this->abandon( $state, $error->plain_text() );
		} catch ( \Throwable $error ) {
			$this->abandon( $state, $error->getMessage() );
		} finally {
			$state->save();
			ImportLock::release();
		}

		return $state;
	}

	public function summary( ImportState $state ): string {
		switch ( $state->stage ) {
			case ImportState::DOWNLOADING:
				return $state->is_from_upload()
					? __( 'Unpacking the feed…', 'ptd-gtfs-schedules' )
					: __( 'Downloading the feed…', 'ptd-gtfs-schedules' );

			case ImportState::LOADING:
				$file = FeedFormat::files()[ $state->file_index ] ?? null;
				return $file ? sprintf(
					/* translators: 1: file name, 2: percent done, 3: number of rows */
					__( 'Importing %1$s: %2$d%% (%3$s rows so far)', 'ptd-gtfs-schedules' ),
					$file->name,
					$this->percent_of_file_done( $file, $state ),
					number_format_i18n( $state->rows[ $file->table ] ?? 0 )
				) : __( 'Finishing…', 'ptd-gtfs-schedules' );

			case ImportState::DONE:
			case ImportState::FAILED:
				return $state->message;

			default:
				return __( 'No import has run yet.', 'ptd-gtfs-schedules' );
		}
	}

	private function unpack( ImportState $state ): void {
		$archive = $state->is_from_upload() ? $state->archive : $this->download_feed_url();
		$version = (string) sha1_file( $archive );

		if ( ! $state->forced && FeedInfo::version() === $version ) {
			wp_delete_file( $archive );
			$state->finish( __( 'The feed has not changed since the last import.', 'ptd-gtfs-schedules' ) );
			return;
		}

		try {
			$directory = $this->downloader->extract( $archive );
		} finally {
			wp_delete_file( $archive );
		}

		FeedFormat::assert_complete( $directory );

		Schema::drop( Schema::STAGING );
		Schema::create( Schema::STAGING );

		$state->start_loading( $directory, $version );
	}

	private function download_feed_url(): string {
		$url = Settings::get( 'feed_url' );

		if ( '' === $url ) {
			throw new ImportError( esc_html__( 'Set the feed URL first.', 'ptd-gtfs-schedules' ) );
		}

		return $this->downloader->download( $url );
	}

	private function load_until( float $deadline, ImportState $state ): void {
		$files = FeedFormat::files();

		while ( isset( $files[ $state->file_index ] ) ) {
			$finished_file = $this->load_file( $files[ $state->file_index ], $state, $deadline );

			if ( ! $finished_file ) {
				return;
			}

			$state->move_to_next_file();
		}

		$this->publish( $state );
	}

	/**
	 * @return bool False when the time ran out before the end of the file.
	 */
	private function load_file( FeedFile $file, ImportState $state, float $deadline ): bool {
		$path = "{$state->directory}/{$file->name}";

		if ( ! is_readable( $path ) ) {
			return true;
		}

		$reader = new CsvReader( $path );
		$reader->seek( $state->offset );

		$batch = new BatchInsert( Schema::table( $file->table, Schema::STAGING ), $file->columns );

		foreach ( $reader->rows() as $row ) {
			$values = $file->map( $row );

			if ( null !== $values ) {
				$batch->add( $values );
			}

			if ( $batch->is_full() ) {
				$state->count_rows( $file->table, $batch->flush() );
				$state->offset = $reader->position();

				if ( microtime( true ) >= $deadline ) {
					return false;
				}
			}
		}

		$state->count_rows( $file->table, $batch->flush() );

		return true;
	}

	private function publish( ImportState $state ): void {
		if ( empty( $state->rows['stop_times'] ) ) {
			throw new ImportError( esc_html__( 'The feed has no usable stop times.', 'ptd-gtfs-schedules' ) );
		}

		$timezone         = $this->feed_timezone();
		$uses_frequencies = FeedFormat::uses_frequencies( $state->directory );

		Schema::refresh_statistics( Schema::STAGING );
		Schema::promote_staging();
		FeedCache::forget_all();

		FeedInfo::save(
			array(
				'version'          => $state->version,
				'timezone'         => $timezone,
				'imported_at'      => time(),
				'rows'             => $state->rows,
				'uses_frequencies' => $uses_frequencies,
			)
		);

		$this->downloader->clean_up();

		$state->finish(
			sprintf(
				/* translators: 1: number of stops, 2: number of trips, 3: number of stop times */
				__( 'Import finished: %1$s stops, %2$s trips, %3$s stop times.', 'ptd-gtfs-schedules' ),
				number_format_i18n( $state->rows['stops'] ?? 0 ),
				number_format_i18n( $state->rows['trips'] ?? 0 ),
				number_format_i18n( $state->rows['stop_times'] )
			)
		);

		do_action( 'ptd_gtfs_schedules_imported', FeedInfo::all() );
	}

	private function abandon( ImportState $state, string $reason ): void {
		if ( $state->is_from_upload() ) {
			wp_delete_file( $state->archive );
		}

		Schema::drop( Schema::STAGING );
		$this->downloader->clean_up();
		$state->fail( $reason );
	}

	private function feed_timezone(): string {
		global $wpdb;

		return (string) $wpdb->get_var(
			$wpdb->prepare( "SELECT agency_timezone FROM %i WHERE agency_timezone <> '' LIMIT 1", Schema::table( 'agency', Schema::STAGING ) )
		);
	}

	private function percent_of_file_done( FeedFile $file, ImportState $state ): int {
		$path = "{$state->directory}/{$file->name}";
		$size = is_readable( $path ) ? (int) filesize( $path ) : 0;

		return $size > 0 ? (int) floor( 100 * $state->offset / $size ) : 0;
	}
}
