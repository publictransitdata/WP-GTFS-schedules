<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

use PtdGtfsSchedules\FeedInfo;
use PtdGtfsSchedules\Schedule\Stops;

defined( 'ABSPATH' ) || exit;

/**
 * The page that shows one stop, e.g. /stop/?stop=1016, or the stops found by name with ?stop_search=.
 * Stop search blocks link to it on their own: it is whichever published page holds the Stop block
 * (or [ptd_gtfs_stop]).
 */
final class StopPage {

	public const SEARCH_ARG = 'stop_search';

	private const STOP_ARG = 'stop';

	public static function register(): void {
		foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $hook ) {
			add_action( $hook, array( self::class, 'forget' ) );
		}

		add_filter( 'document_title_parts', array( self::class, 'title_with_stop' ) );
		add_filter( 'the_title', array( self::class, 'page_heading' ), 10, 2 );
		add_filter( 'wp_robots', array( self::class, 'keep_searches_out_of_search' ) );
	}

	public static function forget(): void {
		self::page()->forget();
	}

	/**
	 * @return string Empty when the site has no stop page yet.
	 */
	public static function url( string $stop_id ): string {
		/**
		 * Filters the address of a stop's page, for sites with their own routing.
		 *
		 * @param string $url     Empty when the site has no stop page.
		 * @param string $stop_id
		 */
		return (string) apply_filters( 'ptd_gtfs_schedules_stop_url', self::page()->url( array( self::STOP_ARG => $stop_id ) ), $stop_id );
	}

	/**
	 * Where the search form leads without JavaScript.
	 *
	 * @return string Empty when the site has no stop page yet.
	 */
	public static function search_url(): string {
		return self::page()->url();
	}

	public static function requested_stop_id(): string {
		return self::query_arg( self::STOP_ARG );
	}

	public static function requested_search(): string {
		return self::query_arg( self::SEARCH_ARG );
	}

	/**
	 * @param array<string, bool|string> $robots
	 * @return array<string, bool|string>
	 */
	public static function keep_searches_out_of_search( array $robots ): array {
		if ( '' !== self::requested_search() && is_singular() && self::page()->id() === get_queried_object_id() ) {
			$robots['noindex'] = true;
		}

		return $robots;
	}

	/**
	 * @param array<string, string> $parts
	 * @return array<string, string>
	 */
	public static function title_with_stop( array $parts ): array {
		$name = is_singular() ? self::shown_stop_name( get_queried_object_id() ) : '';

		if ( '' !== $name ) {
			$parts['title'] = esc_html( $name );
		}

		return $parts;
	}

	/**
	 * The stop's name as the heading of the stop page, wherever the theme prints the page title.
	 */
	public static function page_heading( string $title, int $post_id = 0 ): string {
		$name = in_the_loop() || is_singular() ? self::shown_stop_name( $post_id ) : '';

		return '' !== $name ? Templates::without_shortcodes( esc_html( $name ) ) : $title;
	}

	private static function shown_stop_name( int $post_id ): string {
		$stop_id = self::requested_stop_id();

		if ( '' === $stop_id || self::page()->id() !== $post_id || ! FeedInfo::is_loaded() ) {
			return '';
		}

		return (string) ( ( new Stops() )->find( $stop_id )->stop_name ?? '' );
	}

	private static function page(): BlockPage {
		return new BlockPage( 'ptd_gtfs_schedules_stop_page', 'ptd-gtfs-schedules/stop', 'ptd_gtfs_stop' );
	}

	private static function query_arg( string $name ): string {
		return sanitize_text_field( wp_unslash( $_GET[ $name ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
	}
}
