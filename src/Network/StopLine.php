<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Network;

defined( 'ABSPATH' ) || exit;

/**
 * A line that calls at a stop, in one direction.
 */
final class StopLine {

	/**
	 * @param Line   $line
	 * @param int    $direction Position in the line's list of directions.
	 * @param string $headsign  Where most of its trips from this stop go; may be empty.
	 * @param string $stop_id   The stop itself, or the platform of a station the line uses.
	 * @param bool   $ends_here No trip carries riders further.
	 * @param bool   $can_board
	 */
	public function __construct(
		public readonly Line $line,
		public readonly int $direction,
		public readonly string $headsign,
		public readonly string $stop_id,
		public readonly bool $ends_here,
		public readonly bool $can_board,
	) {}
}
