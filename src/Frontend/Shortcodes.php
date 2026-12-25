<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

use DateTimeImmutable;
use PtdGtfsSchedules\Schedule\ServiceDay;

defined( 'ABSPATH' ) || exit;

/**
 * [ptd_gtfs_departures stop="123" limit="8"]
 * [ptd_gtfs_timetable stop="123" route="7"]
 * [ptd_gtfs_lines modes="tram,bus" layout="destinations" tabs="yes" night="mixed" heading="3"]
 * [ptd_gtfs_line] on the page every list of lines links to; it shows the line from ?line= in the address.
 * [ptd_gtfs_stop_search] anywhere, e.g. on the home page; it leads to the page with [ptd_gtfs_stop].
 * [ptd_gtfs_stop] shows the stop from ?stop= in the address, or a search field.
 */
final class Shortcodes {

	public const DATE_QUERY_ARG = 'gtfs_date';

	public static function register(): void {
		add_shortcode( 'ptd_gtfs_departures', array( self::class, 'departures' ) );
		add_shortcode( 'ptd_gtfs_timetable', array( self::class, 'timetable' ) );
		add_shortcode( 'ptd_gtfs_lines', array( self::class, 'lines' ) );
		add_shortcode( 'ptd_gtfs_line', array( self::class, 'line' ) );
		add_shortcode( 'ptd_gtfs_stop_search', array( self::class, 'stop_search' ) );
		add_shortcode( 'ptd_gtfs_stop', array( self::class, 'stop' ) );
	}

	public static function line(): string {
		return Renderer::line_page();
	}

	public static function stop_search(): string {
		return Renderer::stop_search();
	}

	public static function stop(): string {
		return Renderer::stop_page();
	}

	public static function lines( array|string $attributes ): string {
		return Renderer::line_list( LineListSettings::from_shortcode( (array) $attributes ) );
	}

	public static function departures( array|string $attributes ): string {
		$attributes = shortcode_atts(
			array(
				'stop'  => '',
				'limit' => 8,
			),
			$attributes,
			'ptd_gtfs_departures'
		);

		Assets::enqueue_styles();
		Assets::enqueue_live_refresh();

		$limit = min( Renderer::MAX_DEPARTURES, max( 1, (int) $attributes['limit'] ) );

		return Renderer::departure_board( sanitize_text_field( $attributes['stop'] ), $limit );
	}

	public static function timetable( array|string $attributes ): string {
		$attributes = shortcode_atts(
			array(
				'stop'  => '',
				'route' => '',
			),
			$attributes,
			'ptd_gtfs_timetable'
		);

		Assets::enqueue_styles();

		return Renderer::stop_timetable(
			sanitize_text_field( $attributes['stop'] ),
			sanitize_text_field( $attributes['route'] ),
			self::requested_date()
		);
	}

	public static function requested_date(): DateTimeImmutable {
		// Read-only navigation between days, so there is no nonce to check.
		$requested = sanitize_text_field( wp_unslash( $_GET[ self::DATE_QUERY_ARG ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return ServiceDay::from_ymd( $requested ) ?? ServiceDay::today();
	}
}
