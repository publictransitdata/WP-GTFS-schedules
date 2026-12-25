<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Network;

use PtdGtfsSchedules\FeedCache;
use PtdGtfsSchedules\Schedule\Sql;
use PtdGtfsSchedules\Schedule\Stops;
use PtdGtfsSchedules\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * The lines that call at a stop. Worked out from the stop's own calls: LineDirections reads every
 * trip of a line, which takes too long for all the lines of a busy stop at once.
 */
final class StopLines {

	/**
	 * @return StopLine[] In network order, one entry per direction.
	 */
	public function at( string $stop_id ): array {
		$directions_by_route = FeedCache::remember( 'stop_lines_' . md5( $stop_id ), fn() => $this->find_directions( $stop_id ) );
		$stop_lines          = array();

		foreach ( ( new Lines() )->all() as $line ) {
			foreach ( $directions_by_route[ $line->badge->route_id ] ?? array() as $direction ) {
				$stop_lines[] = new StopLine( $line, $direction['position'], $direction['headsign'], $direction['stop_id'], $direction['ends_here'], $direction['can_board'] );
			}
		}

		return $stop_lines;
	}

	/**
	 * @param array<int, array{route_id: string, direction_id: string|int|null, headsign: string, stop_id: string, trips: string|int, can_board: string|int, goes_on: string|int}> $calls
	 *        Trips that call at the stop, counted per route, direction, headsign and platform.
	 * @param array<int, array{route_id: string, direction_id: string|int|null, headsign: string}>                                                                                 $route_directions
	 *        Every direction and headsign of those routes, also the ones that do not call at the stop.
	 * @return array<string, list<array{position: int, headsign: string, stop_id: string, ends_here: bool, can_board: bool}>> By route id.
	 */
	public static function describe( array $calls, array $route_directions ): array {
		$directions = array();
		foreach ( $route_directions as $row ) {
			$directions[ $row['route_id'] ][ LineDirections::key_of( $row['direction_id'], $row['headsign'] ) ] = true;
		}

		$calls_by_direction = array();
		foreach ( $calls as $call ) {
			$calls_by_direction[ $call['route_id'] ][ LineDirections::key_of( $call['direction_id'], $call['headsign'] ) ][] = $call;
		}

		$described = array();
		foreach ( $calls_by_direction as $route_id => $calls_of_route ) {
			ksort( $directions[ $route_id ] );
			ksort( $calls_of_route );
			$positions = array_flip( array_keys( $directions[ $route_id ] ) );

			foreach ( $calls_of_route as $key => $calls_of_direction ) {
				$described[ $route_id ][] = array( 'position' => $positions[ $key ] ) + self::describe_direction( $calls_of_direction );
			}
		}

		return $described;
	}

	/**
	 * Headsign and platform are those of the most trips riders can take from here, when there are any.
	 *
	 * @param non-empty-list<array{headsign: string, stop_id: string, trips: string|int, can_board: string|int, goes_on: string|int}> $calls
	 * @return array{headsign: string, stop_id: string, ends_here: bool, can_board: bool}
	 */
	private static function describe_direction( array $calls ): array {
		$usefulness = fn( array $call ) => array( $call['goes_on'] && $call['can_board'], (int) $call['trips'] );
		usort( $calls, fn( array $a, array $b ) => $usefulness( $b ) <=> $usefulness( $a ) );

		return array(
			'headsign'  => (string) $calls[0]['headsign'],
			'stop_id'   => (string) $calls[0]['stop_id'],
			'ends_here' => ! array_filter( array_column( $calls, 'goes_on' ) ),
			'can_board' => (bool) array_filter( array_column( $calls, 'can_board' ) ),
		);
	}

	private function find_directions( string $stop_id ): array {
		global $wpdb;

		$stop_ids = ( new Stops() )->with_platforms( $stop_id );

		$sql = 'SELECT t.route_id, t.direction_id, t.trip_headsign AS headsign, st.stop_id, COUNT(*) AS trips,
				MAX(st.pickup_type <> 1) AS can_board,
				MAX(EXISTS (
					SELECT 1 FROM %i later
					WHERE later.trip_id = st.trip_id AND later.stop_sequence > st.stop_sequence
						AND (later.pickup_type <> 1 OR later.drop_off_type <> 1)
				)) AS goes_on
			FROM %i st INNER JOIN %i t ON t.trip_id = st.trip_id
			WHERE st.stop_id IN (' . Sql::placeholders( $stop_ids ) . ') AND (st.pickup_type <> 1 OR st.drop_off_type <> 1)
			GROUP BY t.route_id, t.direction_id, t.trip_headsign, st.stop_id';

		$parameters = array_merge( array( Schema::table( 'stop_times' ), Schema::table( 'stop_times' ), Schema::table( 'trips' ) ), $stop_ids );
		$calls      = $wpdb->get_results( $wpdb->prepare( $sql, $parameters ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders only.

		if ( ! $calls ) {
			return array();
		}

		$route_ids = array_values( array_unique( array_column( $calls, 'route_id' ) ) );

		$sql              = 'SELECT DISTINCT route_id, direction_id, trip_headsign AS headsign FROM %i WHERE route_id IN (' . Sql::placeholders( $route_ids ) . ')';
		$parameters       = array_merge( array( Schema::table( 'trips' ) ), $route_ids );
		$route_directions = $wpdb->get_results( $wpdb->prepare( $sql, $parameters ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders only.

		return self::describe( $calls, $route_directions );
	}
}
