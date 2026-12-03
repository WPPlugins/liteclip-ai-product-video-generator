<?php
/**
 * Plugin-scoped logger — writes to a custom DB table to avoid polluting server error logs.
 *
 * Plugin Check note: this file inserts/reads from a plugin-owned table only ($wpdb->prefix . 'aipvg_logs').
 * Direct query and caching suppressions are intentional.
 *
 * @package AIPVG_Free
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
 * phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class Logger {

	const LEVELS = array( 'debug', 'info', 'warning', 'error' );
	const MAX_ROWS = 100;

	public function log( $level, $context, $message, array $meta = array() ) {
		global $wpdb;
		$level = in_array( $level, self::LEVELS, true ) ? $level : 'info';
		$wpdb->insert(
			$wpdb->prefix . 'aipvg_logs',
			array(
				'level'      => $level,
				'context'    => substr( (string) $context, 0, 64 ),
				'message'    => (string) $message,
				'meta'       => wp_json_encode( $meta ),
				'created_at' => current_time( 'mysql', true ),
			)
		);
		$this->trim();
	}

	public function info( $context, $message, array $meta = array() ) {
		$this->log( 'info', $context, $message, $meta );
	}

	public function error( $context, $message, array $meta = array() ) {
		$this->log( 'error', $context, $message, $meta );
	}

	public function warning( $context, $message, array $meta = array() ) {
		$this->log( 'warning', $context, $message, $meta );
	}

	public function recent( $limit = 100 ) {
		global $wpdb;
		$limit = (int) min( $limit, self::MAX_ROWS );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . 'aipvg_logs ORDER BY created_at DESC LIMIT %d', $limit ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
	}

	public function clear() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( 'TRUNCATE TABLE ' . $wpdb->prefix . 'aipvg_logs' );
	}

	private function trim() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'aipvg_logs' );
		if ( $count > self::MAX_ROWS ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				$wpdb->prepare(
					'DELETE FROM ' . $wpdb->prefix . 'aipvg_logs WHERE id IN (SELECT id FROM (SELECT id FROM ' . $wpdb->prefix . 'aipvg_logs ORDER BY created_at ASC LIMIT %d) t)', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$count - self::MAX_ROWS
				)
			);
		}
	}
}
