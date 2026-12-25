<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Tests\Unit;

use PtdGtfsSchedules\Frontend\StopResults;
use PtdGtfsSchedules\Schedule\StopSearch;
use PHPUnit\Framework\TestCase;

final class StopSearchTest extends TestCase {

	public function test_words_are_looked_for_separately(): void {
		$this->assertSame( array( 'glowny', 'Dworzec' ), StopSearch::words( '  glowny,  Dworzec ' ) );
	}

	public function test_a_single_letter_is_too_short_in_any_alphabet(): void {
		$this->assertSame( array(), StopSearch::words( ' Ł ' ) );
		$this->assertSame( array( 'Łó' ), StopSearch::words( 'Łó' ) );
		$this->assertSame( array(), StopSearch::words( ' , ' ) );
	}

	public function test_codes_tell_only_stops_with_the_same_name_apart(): void {
		$results = new StopResults( array( $this->stop( 'Market', '1' ), $this->stop( 'Market', '2' ), $this->stop( 'Station', '3' ) ) );

		$this->assertSame( array( '1', '2', '' ), array_map( array( $results, 'code_to_tell_apart' ), $results->stops ) );
	}

	private function stop( string $name, string $code ): object {
		return (object) array(
			'stop_id'   => "id-{$code}",
			'stop_code' => $code,
			'stop_name' => $name,
		);
	}
}
