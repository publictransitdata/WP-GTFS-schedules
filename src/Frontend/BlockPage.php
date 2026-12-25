<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Copyright (C) 2026 PUBLICTRANSITDATA.NET

namespace PtdGtfsSchedules\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * The published page that holds a given block (or its shortcode), so other blocks can link to it
 * without any setting. Its id is remembered until a post changes.
 */
final class BlockPage {

	public function __construct(
		private readonly string $option,
		private readonly string $block,
		private readonly string $shortcode,
	) {}

	public function forget(): void {
		delete_option( $this->option );
	}

	/**
	 * @return int 0 when the site has no such page yet.
	 */
	public function id(): int {
		$page = get_option( $this->option );

		if ( false === $page ) {
			$page = $this->find();
			update_option( $this->option, $page );
		}

		return (int) $page;
	}

	/**
	 * @param array<string, string> $args
	 * @return string Empty when the site has no such page yet.
	 */
	public function url( array $args = array() ): string {
		$page = $this->id();

		return $page ? add_query_arg( array_map( 'rawurlencode', $args ), get_permalink( $page ) ) : '';
	}

	/**
	 * The oldest published page or post with the block or the shortcode.
	 */
	private function find(): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM %i
				WHERE post_status = 'publish' AND post_type IN ('page', 'post')
					AND ( post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s )
				ORDER BY ID LIMIT 1",
				$wpdb->posts,
				'%' . $wpdb->esc_like( "<!-- wp:{$this->block} " ) . '%',
				'%' . $wpdb->esc_like( "[{$this->shortcode}]" ) . '%',
				'%' . $wpdb->esc_like( "[{$this->shortcode} " ) . '%'
			)
		);
	}
}
