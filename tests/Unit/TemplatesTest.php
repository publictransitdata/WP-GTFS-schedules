<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Tests\Unit;

use PtdGtfsSchedules\Frontend\StopResults;
use PtdGtfsSchedules\Frontend\Templates;
use PHPUnit\Framework\TestCase;

final class TemplatesTest extends TestCase {

	public function test_a_visitors_search_cannot_run_shortcodes(): void {
		$html = Templates::render(
			'stop-search',
			array(
				'search'             => '[gallery id=7]',
				'results'            => '',
				'action'             => 'https://example.com/stop/',
				'action_args'        => array(),
				'results_url'        => 'https://example.com/stops',
				'field_id'           => 'field',
				'wrapper_attributes' => '',
			)
		);

		$this->assertStringContainsString( 'value="&#91;gallery id=7]"', $html );
		$this->assertStringNotContainsString( '[', $html );
	}

	public function test_names_in_the_feed_cannot_run_shortcodes(): void {
		$stop = (object) array(
			'stop_id'   => '1',
			'stop_code' => '',
			'stop_name' => 'Market [gallery]',
		);

		$html = Templates::render(
			'stop-results',
			array(
				'results'  => new StopResults( array( $stop ) ),
				'stop_url' => fn( string $stop_id ) => "https://example.com/stop/?stop={$stop_id}",
			)
		);

		$this->assertStringContainsString( 'Market &#91;gallery]', $html );
		$this->assertStringNotContainsString( '[', $html );
	}
}
