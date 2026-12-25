<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

use PtdGtfsSchedules\FeedInfo;
use PtdGtfsSchedules\Schedule\StopSearch;

defined( 'ABSPATH' ) || exit;

/**
 * Stops found by name, and how to say so.
 */
final class StopResults {

	/**
	 * @param object[] $stops     stop_id, stop_code and stop_name.
	 * @param bool     $has_more  More stops match than are listed.
	 * @param bool     $too_short The search was too short to look for.
	 */
	public function __construct(
		public readonly array $stops,
		public readonly bool $has_more = false,
		public readonly bool $too_short = false,
	) {}

	public static function of( string $search ): self {
		$stops = FeedInfo::is_loaded() ? ( new StopSearch() )->find( $search ) : array();

		return new self(
			array_slice( $stops, 0, StopSearch::LIMIT ),
			count( $stops ) > StopSearch::LIMIT,
			! StopSearch::words( $search )
		);
	}

	public function summary(): string {
		if ( $this->too_short ) {
			/* translators: %d: number of letters */
			return sprintf( _n( 'Type at least %d letter of the name.', 'Type at least %d letters of the name.', StopSearch::MIN_LENGTH, 'ptd-gtfs-schedules' ), StopSearch::MIN_LENGTH );
		}

		if ( ! $this->stops ) {
			return __( 'No stops found.', 'ptd-gtfs-schedules' );
		}

		if ( $this->has_more ) {
			/* translators: %d: number of stops listed */
			return sprintf( _n( 'The first %d stop. Type more of the name to narrow it down.', 'The first %d stops. Type more of the name to narrow them down.', count( $this->stops ), 'ptd-gtfs-schedules' ), count( $this->stops ) );
		}

		/* translators: %d: number of stops */
		return sprintf( _n( '%d stop found.', '%d stops found.', count( $this->stops ), 'ptd-gtfs-schedules' ), count( $this->stops ) );
	}

	/**
	 * The stop's code, only where another stop in the list has the same name.
	 */
	public function code_to_tell_apart( object $stop ): string {
		$same_name = array_filter( $this->stops, fn( object $other ) => $other->stop_name === $stop->stop_name );

		return count( $same_name ) > 1 ? (string) $stop->stop_code : '';
	}
}
