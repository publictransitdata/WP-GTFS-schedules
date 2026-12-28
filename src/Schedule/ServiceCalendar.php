<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Schedule;

use DateTimeImmutable;
use PtdGtfsSchedules\FeedCache;
use PtdGtfsSchedules\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Answers "which services run on this date": the weekly pattern from calendar.txt,
 * plus services added and minus services removed in calendar_dates.txt.
 */
final class ServiceCalendar {

	private const SERVICE_ADDED   = 1;
	private const SERVICE_REMOVED = 2;

	private const CACHED_DAYS_AROUND_TODAY = 31;

	/**
	 * @return string[] service_id values.
	 */
	public function services_on( DateTimeImmutable $date ): array {
		$find = fn() => $this->find_services( (int) $date->format( 'Ymd' ), strtolower( $date->format( 'l' ) ) );

		return self::is_near_today( $date ) ? FeedCache::remember( 'services_' . $date->format( 'Ymd' ), $find ) : $find();
	}

	/**
	 * Visitors can ask for any date in the address. Caching them all would let anyone fill the database.
	 */
	private static function is_near_today( DateTimeImmutable $date ): bool {
		return abs( $date->getTimestamp() - time() ) <= self::CACHED_DAYS_AROUND_TODAY * DAY_IN_SECONDS;
	}

	private function find_services( int $day, string $weekday ): array {
		$weekly  = $this->weekly_services( $day, $weekday );
		$added   = $this->exceptions( $day, self::SERVICE_ADDED );
		$removed = $this->exceptions( $day, self::SERVICE_REMOVED );

		return array_values( array_diff( array_unique( array_merge( $weekly, $added ) ), $removed ) );
	}

	private function weekly_services( int $day, string $weekday ): array {
		global $wpdb;

		return $wpdb->get_col(
			$wpdb->prepare(
				'SELECT service_id FROM %i WHERE %i = 1 AND start_date <= %d AND end_date >= %d',
				Schema::table( 'calendar' ),
				$weekday,
				$day,
				$day
			)
		);
	}

	private function exceptions( int $day, int $exception_type ): array {
		global $wpdb;

		return $wpdb->get_col(
			$wpdb->prepare(
				'SELECT service_id FROM %i WHERE service_date = %d AND exception_type = %d',
				Schema::table( 'calendar_dates' ),
				$day,
				$exception_type
			)
		);
	}
}
