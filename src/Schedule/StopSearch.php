<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Schedule;

use PtdGtfsSchedules\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Finds stops by name for riders: a station instead of each of its platforms, and no stops where
 * riders can neither get on nor off, such as depots.
 */
final class StopSearch {

	public const MIN_LENGTH = 2;
	public const LIMIT      = 20;

	private const MAX_WORDS = 6;

	/**
	 * Treats "ł" and "l" as the same letter, as most default collations do not.
	 */
	private const NAME = 'CONVERT(s.stop_name USING utf8mb4) COLLATE utf8mb4_unicode_520_ci';

	/**
	 * @return object[] Up to LIMIT + 1 stops, so callers can tell that there are more; names starting with the search first.
	 */
	public function find( string $search ): array {
		global $wpdb;

		$words = self::words( $search );

		if ( ! $words ) {
			return array();
		}

		$contains = fn( string $word ) => '%' . $wpdb->esc_like( $word ) . '%';

		// Neither EXISTS nor INNER JOIN: with outdated table statistics MariaDB may then read every stop time of the feed.
		$sql = 'SELECT s.stop_id, s.stop_code, s.stop_name FROM %i s
			WHERE ((' . implode( ' AND ', array_fill( 0, count( $words ), self::NAME . ' LIKE %s' ) ) . ") OR s.stop_code = %s)
				AND s.parent_station = '' AND s.location_type IN (0, 1)
				AND COALESCE(
					(SELECT 1 FROM %i st WHERE st.stop_id = s.stop_id AND (st.pickup_type <> 1 OR st.drop_off_type <> 1) LIMIT 1),
					(SELECT 1 FROM %i platform STRAIGHT_JOIN %i st ON st.stop_id = platform.stop_id
						WHERE platform.parent_station = s.stop_id AND (st.pickup_type <> 1 OR st.drop_off_type <> 1) LIMIT 1)
				) = 1
			ORDER BY " . self::NAME . ' LIKE %s DESC, s.stop_name, s.stop_code
			LIMIT %d';

		$parameters = array_merge(
			array( Schema::table( 'stops' ) ),
			array_map( $contains, $words ),
			array(
				implode( ' ', $words ),
				Schema::table( 'stop_times' ),
				Schema::table( 'stops' ),
				Schema::table( 'stop_times' ),
				$wpdb->esc_like( implode( ' ', $words ) ) . '%',
				self::LIMIT + 1,
			)
		);

		return $wpdb->get_results( $wpdb->prepare( $sql, $parameters ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- a constant and placeholders only.
	}

	/**
	 * Every word must be in the name, in any order: "glowny dworzec" finds "Dworzec Główny".
	 *
	 * @return string[] None when the search is too short.
	 */
	public static function words( string $search ): array {
		$search = trim( $search );

		if ( mb_strlen( $search ) < self::MIN_LENGTH ) {
			return array();
		}

		return array_slice( (array) preg_split( '/[\s,]+/u', $search, -1, PREG_SPLIT_NO_EMPTY ), 0, self::MAX_WORDS );
	}
}
