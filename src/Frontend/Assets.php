<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Registered on init, before the blocks, because block.json refers to the stylesheet by its handle.
 */
final class Assets {

	public const STYLE = 'ptd-gtfs-schedules';

	private const DEPARTURES_SCRIPT = 'ptd-gtfs-schedules-departures';
	private const LINE_TABS_SCRIPT  = 'ptd-gtfs-schedules-line-tabs';
	private const CLOCK_SCRIPT      = 'ptd-gtfs-schedules-timetable-clock';
	private const ROUTE_MAP_SCRIPT  = 'ptd-gtfs-schedules-route-map';
	private const SEARCH_SCRIPT     = 'ptd-gtfs-schedules-stop-search';

	public static function register(): void {
		wp_register_style( self::STYLE, self::url( 'assets/css/ptd-gtfs-schedules.css' ), array(), self::version( 'assets/css/ptd-gtfs-schedules.css' ) );
		self::register_footer_script( self::DEPARTURES_SCRIPT, 'assets/js/departures.js' );
		self::register_footer_script( self::LINE_TABS_SCRIPT, 'assets/js/line-tabs.js' );
		self::register_footer_script( self::CLOCK_SCRIPT, 'assets/js/timetable-clock.js' );
		self::register_footer_script( self::ROUTE_MAP_SCRIPT, 'assets/js/route-map.js' );
		self::register_footer_script( self::SEARCH_SCRIPT, 'assets/js/stop-search.js' );
	}

	public static function url( string $file ): string {
		return plugins_url( $file, PTD_GTFS_SCHEDULES_FILE );
	}

	/**
	 * Browsers keep a file until its version changes. On development sites files change between
	 * releases, so there the version follows the file.
	 */
	public static function version( string $file ): string {
		return 'development' === wp_get_environment_type()
			? PTD_GTFS_SCHEDULES_VERSION . '.' . filemtime( PTD_GTFS_SCHEDULES_DIR . '/' . $file )
			: PTD_GTFS_SCHEDULES_VERSION;
	}

	public static function enqueue_styles(): void {
		wp_enqueue_style( self::STYLE );
	}

	public static function enqueue_live_refresh(): void {
		wp_enqueue_script( self::DEPARTURES_SCRIPT );
	}

	public static function enqueue_line_tabs(): void {
		wp_enqueue_script( self::LINE_TABS_SCRIPT );
	}

	public static function enqueue_timetable_clock(): void {
		wp_enqueue_script( self::CLOCK_SCRIPT );
	}

	public static function enqueue_route_map(): void {
		wp_enqueue_script( self::ROUTE_MAP_SCRIPT );
	}

	public static function enqueue_stop_search(): void {
		wp_enqueue_script( self::SEARCH_SCRIPT );
	}

	private static function register_footer_script( string $handle, string $file ): void {
		wp_register_script(
			$handle,
			self::url( $file ),
			array(),
			self::version( $file ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
