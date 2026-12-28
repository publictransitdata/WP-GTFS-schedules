<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

use PtdGtfsSchedules\Settings;

defined( 'ABSPATH' ) || exit;

final class Templates {

	/**
	 * Themes can override a template by copying it to "ptd-gtfs-schedules/{name}.php" in the theme.
	 */
	public static function render( string $name, array $args ): string {
		$path = locate_template( "ptd-gtfs-schedules/{$name}.php" );

		if ( '' === $path ) {
			$path = PTD_GTFS_SCHEDULES_DIR . "/templates/{$name}.php";
		}

		ob_start();
		load_template( $path, false, $args );

		return self::without_shortcodes( (string) ob_get_clean() );
	}

	/**
	 * WordPress runs shortcodes in a page after its blocks are rendered, so a visitor's search or a
	 * name in the feed such as "[gallery]" would run too. Browsers show the entity as a plain "[".
	 */
	public static function without_shortcodes( string $html ): string {
		return str_replace( '[', '&#91;', $html );
	}

	/**
	 * Configuration problems are only worth showing to people who can fix them.
	 */
	public static function notice_for_editors( string $message ): string {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		return '<p class="gtfs-notice">' . esc_html( $message ) . '</p>';
	}

	public static function data_attribution(): string {
		$attribution = Settings::get( 'attribution' );

		return '' === $attribution ? '' : '<p class="gtfs-attribution">' . esc_html( $attribution ) . '</p>';
	}
}
