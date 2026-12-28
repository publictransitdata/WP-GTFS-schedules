<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

/*
 * Unit tests run without WordPress. These stand-ins cover only what the tested classes call.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function _n( string $single, string $plural, int $number, string $domain = 'default' ): string {
	return 1 === $number ? $single : $plural;
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function esc_url( string $url ): string {
	return htmlspecialchars( $url, ENT_QUOTES );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html( $text );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo esc_attr( $text );
}

function locate_template( string $name ): string {
	return '';
}

function load_template( string $path, bool $load_once, array $args ): void {
	require $path;
}

function get_option( string $name, mixed $fallback = false ): mixed {
	return $fallback;
}

function get_transient( string $name ): mixed {
	return $GLOBALS['test_transients'][ $name ] ?? false;
}

function set_transient( string $name, mixed $value, int $expiration = 0 ): bool {
	$GLOBALS['test_transients'][ $name ] = $value;

	return true;
}

define( 'PTD_GTFS_SCHEDULES_DIR', dirname( __DIR__ ) );

require dirname( __DIR__ ) . '/vendor/autoload.php';
require dirname( __DIR__ ) . '/src/autoload.php';
