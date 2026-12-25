<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

use PtdGtfsSchedules\Network\Lines;
use PtdGtfsSchedules\Network\TransportMode;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks are described in blocks/{name}/block.json and rendered on the server,
 * so the editor previews exactly what visitors will see.
 */
final class Blocks {

	private const LINES = 'ptd-gtfs-schedules/lines';

	/** Folder in blocks/, also the block's name after the namespace => method that renders it. */
	private const RENDERERS = array(
		'lines'       => 'render_lines',
		'line'        => 'render_line',
		'stop-search' => 'render_stop_search',
		'stop'        => 'render_stop',
	);

	public static function register(): void {
		foreach ( self::RENDERERS as $block => $renderer ) {
			register_block_type(
				PTD_GTFS_SCHEDULES_DIR . "/blocks/{$block}",
				array( 'render_callback' => array( self::class, $renderer ) )
			);

			wp_set_script_translations( self::editor_script( "ptd-gtfs-schedules/{$block}" ), 'ptd-gtfs-schedules' );
		}
	}

	public static function render_lines( array $attributes ): string {
		return Renderer::line_list( LineListSettings::from_block_attributes( $attributes ), true );
	}

	public static function render_line(): string {
		return Renderer::line_page( true );
	}

	public static function render_stop_search(): string {
		return Renderer::stop_search( true );
	}

	public static function render_stop(): string {
		return Renderer::stop_page( true );
	}

	/**
	 * The editor offers only the transport modes the imported feed has.
	 */
	public static function describe_feed_to_editor(): void {
		$modes = array_map(
			fn( TransportMode $mode ) => array(
				'value' => $mode->value,
				'label' => $mode->label(),
			),
			( new Lines() )->modes()
		);

		wp_add_inline_script(
			self::editor_script( self::LINES ),
			'window.ptdGtfsSchedulesEditor = ' . wp_json_encode( array( 'modes' => $modes ) ) . ';',
			'before'
		);
	}

	private static function editor_script( string $block ): string {
		return generate_block_asset_handle( $block, 'editorScript' );
	}
}
