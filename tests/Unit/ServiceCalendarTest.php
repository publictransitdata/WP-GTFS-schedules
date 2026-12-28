<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Tests\Unit;

use DateTimeImmutable;
use PtdGtfsSchedules\Schedule\ServiceCalendar;
use PHPUnit\Framework\TestCase;

final class ServiceCalendarTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['test_transients'] = array();
		$GLOBALS['wpdb']            = new class() { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress is not loaded in unit tests.
			public string $prefix = 'wp_';

			public function prepare( string $query, mixed ...$values ): string {
				return $query;
			}

			public function get_col( string $query ): array {
				return str_contains( $query, 'start_date' ) ? array( 'weekdays' ) : array();
			}
		};
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'], $GLOBALS['test_transients'] );
	}

	public function test_services_of_days_near_today_are_cached(): void {
		$this->assertSame( array( 'weekdays' ), ( new ServiceCalendar() )->services_on( new DateTimeImmutable( 'today' ) ) );
		$this->assertCount( 1, $GLOBALS['test_transients'] );
	}

	public function test_services_of_distant_days_are_found_but_not_cached(): void {
		foreach ( array( '1000-01-01', '-40 days', '+40 days', '9999-12-31' ) as $date ) {
			$this->assertSame( array( 'weekdays' ), ( new ServiceCalendar() )->services_on( new DateTimeImmutable( $date ) ) );
		}

		$this->assertSame( array(), $GLOBALS['test_transients'] );
	}
}
