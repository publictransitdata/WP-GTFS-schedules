<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Tests\Unit;

use PtdGtfsSchedules\Network\StopLines;
use PHPUnit\Framework\TestCase;

final class StopLinesTest extends TestCase {

	public function test_each_direction_is_an_entry_with_its_position_on_the_line_page(): void {
		$entries = StopLines::describe(
			array( $this->call( '8', '1', 'Jelitkowo', 'A' ), $this->call( '8', '0', 'Stogi', 'B' ) ),
			array( $this->direction( '8', '1', 'Jelitkowo' ), $this->direction( '8', '0', 'Stogi' ) )
		);

		$this->assertSame( array( 0, 1 ), array_column( $entries['8'], 'position' ) );
		$this->assertSame( array( 'Stogi', 'Jelitkowo' ), array_column( $entries['8'], 'headsign' ) );
		$this->assertSame( array( 'B', 'A' ), array_column( $entries['8'], 'stop_id' ) );
	}

	public function test_a_direction_that_skips_the_stop_still_counts_for_the_position(): void {
		$entries = StopLines::describe(
			array( $this->call( '8', '1', 'Jelitkowo', 'A' ) ),
			array( $this->direction( '8', '0', 'Stogi' ), $this->direction( '8', '1', 'Jelitkowo' ) )
		);

		$this->assertSame( array( 1 ), array_column( $entries['8'], 'position' ) );
	}

	public function test_without_direction_ids_each_headsign_is_a_direction(): void {
		$entries = StopLines::describe(
			array( $this->call( '8', null, 'Stogi', 'A' ) ),
			array( $this->direction( '8', null, 'Stogi' ), $this->direction( '8', null, 'Jelitkowo' ) )
		);

		$this->assertSame( array( 1 ), array_column( $entries['8'], 'position' ) );
	}

	public function test_the_line_ends_here_only_when_no_trip_goes_on(): void {
		$directions = array( $this->direction( '8', '0', 'Stogi' ), $this->direction( '8', '0', 'Depot' ) );

		$all_end  = StopLines::describe( array( $this->call( '8', '0', 'Stogi', 'A', 90, false ) ), $directions );
		$some_end = StopLines::describe( array( $this->call( '8', '0', 'Depot', 'A', 90, false ), $this->call( '8', '0', 'Stogi', 'A', 10 ) ), $directions );

		$this->assertTrue( $all_end['8'][0]['ends_here'] );
		$this->assertFalse( $some_end['8'][0]['ends_here'] );
		$this->assertSame( 'Stogi', $some_end['8'][0]['headsign'] );
	}

	public function test_a_station_links_to_the_platform_with_most_trips_to_board(): void {
		$entries = StopLines::describe(
			array( $this->call( '8', '0', 'Stogi', 'P1', 99, true, false ), $this->call( '8', '0', 'Stogi', 'P2', 3 ), $this->call( '8', '0', 'Stogi', 'P3', 20 ) ),
			array( $this->direction( '8', '0', 'Stogi' ) )
		);

		$this->assertCount( 1, $entries['8'] );
		$this->assertSame( 'P3', $entries['8'][0]['stop_id'] );
		$this->assertTrue( $entries['8'][0]['can_board'] );
	}

	private function direction( string $route_id, ?string $direction_id, string $headsign ): array {
		return compact( 'route_id', 'direction_id', 'headsign' );
	}

	private function call( string $route_id, ?string $direction_id, string $headsign, string $stop_id, int $trips = 1, bool $goes_on = true, bool $can_board = true ): array {
		return array(
			'trips'     => (string) $trips,
			'goes_on'   => $goes_on ? '1' : '0',
			'can_board' => $can_board ? '1' : '0',
			'stop_id'   => $stop_id,
		) + $this->direction( $route_id, $direction_id, $headsign );
	}
}
