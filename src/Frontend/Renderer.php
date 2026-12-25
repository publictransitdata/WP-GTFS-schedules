<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

use DateTimeImmutable;
use PtdGtfsSchedules\FeedInfo;
use PtdGtfsSchedules\Network\Line;
use PtdGtfsSchedules\Network\LineDirection;
use PtdGtfsSchedules\Network\LineDirections;
use PtdGtfsSchedules\Network\Lines;
use PtdGtfsSchedules\Network\StopLine;
use PtdGtfsSchedules\Network\StopLines;
use PtdGtfsSchedules\Schedule\Departure;
use PtdGtfsSchedules\Schedule\Departures;
use PtdGtfsSchedules\Schedule\ServiceDay;
use PtdGtfsSchedules\Schedule\StopTimetable;
use PtdGtfsSchedules\Schedule\TimetableDeparture;
use PtdGtfsSchedules\Schedule\TimetableSection;
use PtdGtfsSchedules\Schedule\Stops;
use PtdGtfsSchedules\Schedule\Trip;
use PtdGtfsSchedules\Schedule\Trips;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the HTML of the departure board, the stop timetable, the lists of lines and the stop search.
 * Shared by the blocks, the shortcodes and the REST endpoint that refreshes boards.
 */
final class Renderer {

	public const MAX_DEPARTURES = 30;

	private const STOP_PAGE_DEPARTURES = 10;

	public static function departure_board( string $stop_id, int $limit ): string {
		$stop = self::find_stop( $stop_id );

		if ( is_string( $stop ) ) {
			return $stop;
		}

		$now = ServiceDay::now();

		return Templates::render(
			'departures',
			array(
				'stop'        => $stop,
				'now'         => $now,
				'departures'  => ( new Departures() )->next_from( $stop->stop_id, $now, $limit ),
				'refresh_url' => RestController::departures_url( $stop->stop_id, $limit ),
				'trip_url'    => fn( Departure $departure ) => LinePage::trip_url( $departure->route->route_id, $departure->trip_id, $departure->service_date, $departure->stop_id ),
				'attribution' => Templates::data_attribution(),
			)
		);
	}

	public static function stop_timetable( string $stop_id, string $route_id, DateTimeImmutable $date, ?int $direction_id = null ): string {
		$stop = self::find_stop( $stop_id );

		if ( is_string( $stop ) ) {
			return $stop;
		}

		return Templates::render(
			'timetable',
			array(
				'stop'        => $stop,
				'date'        => $date,
				'sections'    => ( new StopTimetable() )->for_date( $stop->stop_id, $date, $route_id, $direction_id ),
				'trip_url'    => fn( TimetableSection $section, TimetableDeparture $departure ) => LinePage::trip_url( $section->route->route_id, $departure->trip_id, $date, $departure->stop_id ),
				'attribution' => Templates::data_attribution(),
			)
		);
	}

	/**
	 * @param LineListSettings $settings
	 * @param bool             $is_block Rendered by the Lines block, whose wrapper carries the block's own classes and styles.
	 */
	public static function line_list( LineListSettings $settings, bool $is_block = false ): string {
		if ( ! FeedInfo::is_loaded() ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: no feed has been imported yet.', 'ptd-gtfs-schedules' ) );
		}

		$groups = ( new Lines() )->grouped( $settings->modes, $settings->night_lines_apart );

		if ( ! $groups ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: the feed has no lines of the chosen transport modes.', 'ptd-gtfs-schedules' ) );
		}

		Assets::enqueue_styles();

		$wrapper = array( 'class' => "gtfs-lines gtfs-lines--{$settings->layout}" );

		if ( $settings->tabs ) {
			$wrapper['data-gtfs-tabs'] = 'true';
			Assets::enqueue_line_tabs();
		}

		return Templates::render(
			'lines',
			array(
				'groups'             => $groups,
				'settings'           => $settings,
				'line_url'           => array( LinePage::class, 'url' ),
				'wrapper_attributes' => self::wrapper_attributes( $wrapper, $is_block ),
				'id_prefix'          => wp_unique_id( 'gtfs-lines-' ),
				'attribution'        => Templates::data_attribution(),
			)
		);
	}

	/**
	 * The line from ?line= in the address: its directions, the stops of the chosen direction and the
	 * timetable of the chosen stop, or with ?trip= one of its trips. Without a line the page lists
	 * every line, each linking back here; the editor preview shows the first line instead.
	 *
	 * @param bool $is_block Rendered by the Line block, whose wrapper carries the block's own classes and styles.
	 */
	public static function line_page( bool $is_block = false ): string {
		if ( ! FeedInfo::is_loaded() ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: no feed has been imported yet.', 'ptd-gtfs-schedules' ) );
		}

		$lines    = new Lines();
		$route_id = LinePage::requested_route_id();

		if ( '' === $route_id && ! wp_is_serving_rest_request() ) {
			return self::line_list( new LineListSettings(), $is_block );
		}

		$line = '' === $route_id ? ( $lines->all()[0] ?? null ) : $lines->find( $route_id );

		if ( null === $line ) {
			return '<p class="gtfs-notice">' . esc_html__( 'This line is not in the current timetable. Choose a line:', 'ptd-gtfs-schedules' ) . '</p>'
				. self::line_list( new LineListSettings(), $is_block );
		}

		$directions = ( new LineDirections() )->of( $line );
		$notice     = '';

		if ( '' !== LinePage::requested_trip_id() ) {
			$trips = new Trips();
			$trip  = $trips->find( LinePage::requested_trip_id(), Shortcodes::requested_date() );
			$trip  = $trip && $trip->route->route_id === $line->badge->route_id ? $trip : null;

			if ( $trip && $trips->runs_that_day( $trip ) ) {
				return self::trip_view( $line, $trip, $directions, $is_block );
			}

			$notice = $trip
				? __( 'This trip does not run on this day.', 'ptd-gtfs-schedules' )
				: __( 'This trip is no longer in the timetable.', 'ptd-gtfs-schedules' );
			$notice = '<p class="gtfs-notice">' . esc_html( $notice ) . '</p>';
		}

		$direction = $directions[ LinePage::requested_direction() ] ?? $directions[0] ?? null;
		$stop_id   = $direction ? LinePage::requested_stop( $direction ) : '';
		$date      = Shortcodes::requested_date();

		Assets::enqueue_styles();
		Assets::enqueue_timetable_clock();
		Assets::enqueue_route_map();

		return $notice . Templates::render(
			'line',
			array(
				'line'               => $line,
				'directions'         => $directions,
				'direction'          => $direction,
				'stop'               => $direction?->stop( $stop_id ),
				'date'               => $date,
				'now'                => ServiceDay::now(),
				'timetable'          => $direction && ! $direction->ends_at( $stop_id ) && $direction->can_board_at( $stop_id )
					? ( new StopTimetable() )->for_line( $stop_id, $date, $line->badge->route_id, $direction )
					: null,
				'direction_url'      => array( LinePage::class, 'direction_url' ),
				'stop_url'           => array( LinePage::class, 'stop_url' ),
				'day_url'            => fn( DateTimeImmutable $day ) => add_query_arg( Shortcodes::DATE_QUERY_ARG, $day->format( 'Y-m-d' ) ),
				'trip_url'           => fn( TimetableDeparture $departure ) => LinePage::trip_url( $line->badge->route_id, $departure->trip_id, $date, $departure->stop_id ),
				'wrapper_attributes' => self::wrapper_attributes( array( 'class' => 'gtfs-line' ), $is_block ),
				'attribution'        => Templates::data_attribution(),
			)
		);
	}

	/**
	 * @param Line            $line
	 * @param Trip            $trip
	 * @param LineDirection[] $directions
	 * @param bool            $is_block
	 */
	private static function trip_view( Line $line, Trip $trip, array $directions, bool $is_block ): string {
		$position  = array_key_first( array_filter( $directions, fn( LineDirection $direction ) => $direction->is_taken_by( $trip ) ) );
		$direction = null === $position ? null : $directions[ $position ];
		$from      = $trip->boarding_position( LinePage::requested_stop_id() );
		$from_stop = null === $from ? null : $trip->calls[ $from ];

		$timetable_url = function ( string $stop_id ) use ( $direction, $position ): string {
			$has_timetable = $direction && $direction->has_stop( $stop_id ) && $direction->can_board_at( $stop_id ) && ! $direction->ends_at( $stop_id );

			return $has_timetable ? LinePage::timetable_url( (int) $position, $stop_id ) : '';
		};

		$back_url = $from_stop ? $timetable_url( $from_stop->stop_id ) : '';

		Assets::enqueue_styles();
		Assets::enqueue_timetable_clock();

		return Templates::render(
			'trip',
			array(
				'line'               => $line,
				'trip'               => $trip,
				'note'               => $direction?->note_for( $trip->trip_id )?->text(),
				'from'               => $from,
				'back_stop'          => '' !== $back_url ? $from_stop : null,
				'now'                => ServiceDay::now(),
				'timetable_url'      => $timetable_url,
				'back_url'           => '' !== $back_url ? $back_url : LinePage::url( $line ),
				'wrapper_attributes' => self::wrapper_attributes( array( 'class' => 'gtfs-trip' ), $is_block ),
				'attribution'        => Templates::data_attribution(),
			)
		);
	}

	/**
	 * @param bool $is_block Rendered by the Stop search block, whose wrapper carries the block's own classes and styles.
	 */
	public static function stop_search( bool $is_block = false ): string {
		if ( ! FeedInfo::is_loaded() ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: no feed has been imported yet.', 'ptd-gtfs-schedules' ) );
		}

		if ( '' === StopPage::search_url() ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: publish a page with the Stop block first; the search opens stops there.', 'ptd-gtfs-schedules' ) );
		}

		return self::stop_search_form( '', $is_block );
	}

	/**
	 * The stop from ?stop= in the address: its next departures and the lines that call there.
	 * Without a stop the page is a search field, with the stops found when the form was sent without JavaScript.
	 *
	 * @param bool $is_block Rendered by the Stop block, whose wrapper carries the block's own classes and styles.
	 */
	public static function stop_page( bool $is_block = false ): string {
		if ( ! FeedInfo::is_loaded() ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: no feed has been imported yet.', 'ptd-gtfs-schedules' ) );
		}

		$stop_id = StopPage::requested_stop_id();

		if ( '' === $stop_id ) {
			return self::stop_search_form( StopPage::requested_search(), $is_block );
		}

		$stop = ( new Stops() )->find( $stop_id );

		if ( null === $stop ) {
			return '<p class="gtfs-notice">' . esc_html__( 'This stop is not in the current timetable. Find another stop:', 'ptd-gtfs-schedules' ) . '</p>'
				. self::stop_search_form( '', $is_block );
		}

		Assets::enqueue_styles();
		Assets::enqueue_live_refresh();

		return Templates::render(
			'stop',
			array(
				'stop'               => $stop,
				'departures'         => self::departure_board( $stop->stop_id, self::STOP_PAGE_DEPARTURES ),
				'lines'              => ( new StopLines() )->at( $stop->stop_id ),
				'line_url'           => fn( StopLine $stop_line ) => LinePage::url_at_stop( $stop_line->line, $stop_line->direction, $stop_line->stop_id ),
				'wrapper_attributes' => self::wrapper_attributes( array( 'class' => 'gtfs-stop' ), $is_block ),
			)
		);
	}

	public static function stop_results( StopResults $results ): string {
		return Templates::render(
			'stop-results',
			array(
				'results'  => $results,
				'stop_url' => array( StopPage::class, 'url' ),
			)
		);
	}

	private static function stop_search_form( string $search, bool $is_block ): string {
		Assets::enqueue_styles();
		Assets::enqueue_stop_search();

		$action = StopPage::search_url();
		wp_parse_str( (string) wp_parse_url( $action, PHP_URL_QUERY ), $action_args );

		return Templates::render(
			'stop-search',
			array(
				'search'             => $search,
				'results'            => '' === $search ? '' : self::stop_results( StopResults::of( $search ) ),
				'action'             => $action,
				'action_args'        => array_filter( $action_args, 'is_string' ),
				'results_url'        => RestController::stops_url(),
				'field_id'           => wp_unique_id( 'gtfs-stop-search-' ),
				'wrapper_attributes' => self::wrapper_attributes( array( 'class' => 'gtfs-stop-search' ), $is_block ),
			)
		);
	}

	/**
	 * @param array<string, string> $attributes
	 */
	private static function wrapper_attributes( array $attributes, bool $is_block ): string {
		return $is_block ? get_block_wrapper_attributes( $attributes ) : self::html_attributes( $attributes );
	}

	/**
	 * @param array<string, string> $attributes
	 */
	private static function html_attributes( array $attributes ): string {
		return implode(
			' ',
			array_map(
				fn( string $name, string $value ) => sprintf( '%s="%s"', esc_attr( $name ), esc_attr( $value ) ),
				array_keys( $attributes ),
				$attributes
			)
		);
	}

	/**
	 * @return object|string The stop, or a notice explaining why it cannot be shown.
	 */
	private static function find_stop( string $stop_id ): object|string {
		if ( ! FeedInfo::is_loaded() ) {
			return Templates::notice_for_editors( __( 'PTD GTFS Schedules: no feed has been imported yet.', 'ptd-gtfs-schedules' ) );
		}

		$stop = ( new Stops() )->find( $stop_id );

		if ( null === $stop ) {
			/* translators: %s: stop id */
			return Templates::notice_for_editors( sprintf( __( 'PTD GTFS Schedules: there is no stop with id "%s" in the feed.', 'ptd-gtfs-schedules' ), $stop_id ) );
		}

		return $stop;
	}
}
