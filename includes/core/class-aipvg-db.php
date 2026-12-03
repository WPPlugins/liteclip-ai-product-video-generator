<?php
/**
 * Lightweight DB helper — wraps $wpdb prepared queries for the videos and logs tables.
 *
 * Plugin Check note: every query in this class targets plugin-owned tables. Table names
 * are concatenated from $wpdb->prefix (no user input). The direct-query and interpolation
 * suppressions are file-scoped here intentionally.
 *
 * @package AIPVG_Free
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
 * phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class Db {

	/**
	 * Columns of the videos table as this edition creates it. The table is shared with the Pro
	 * edition, which adds columns of its own, so nothing else is ever written here.
	 */
	const VIDEO_COLUMNS = array( 'product_id', 'provider', 'status', 'job_reference', 'source_image_ids', 'prompt', 'duration', 'video_url', 'attachment_id', 'thumbnail_url', 'error_message', 'created_at', 'updated_at' );

	public function videos_table() {
		global $wpdb;
		return $wpdb->prefix . 'aipvg_videos';
	}

	public function logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'aipvg_logs';
	}

	public function insert_video( array $data ) {
		global $wpdb;
		$data = wp_parse_args(
			$data,
			array(
				'product_id'       => 0,
				'provider'         => '',
				'status'           => 'pending',
				'job_reference'    => '',
				'source_image_ids' => '',
				'prompt'           => '',
				'duration'         => 5,
				'video_url'        => '',
				'attachment_id'    => 0,
				'thumbnail_url'    => '',
				'error_message'    => '',
				'created_at'       => current_time( 'mysql', true ),
				'updated_at'       => current_time( 'mysql', true ),
			)
		);
		// An unknown column makes the whole INSERT fail, and the video would never reach the library.
		$data = array_intersect_key( $data, array_flip( self::VIDEO_COLUMNS ) );
		return false === $wpdb->insert( $this->videos_table(), $data ) ? 0 : (int) $wpdb->insert_id;
	}

	public function update_video( $id, array $data ) {
		global $wpdb;
		$data['updated_at'] = current_time( 'mysql', true );
		$data               = array_intersect_key( $data, array_flip( self::VIDEO_COLUMNS ) );
		return (int) $wpdb->update( $this->videos_table(), $data, array( 'id' => (int) $id ) );
	}

	public function get_video( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->videos_table() . ' WHERE id = %d', $id ), ARRAY_A );
	}

	public function delete_video( $id ) {
		global $wpdb;
		return (int) $wpdb->delete( $this->videos_table(), array( 'id' => (int) $id ) );
	}

	public function list_videos( array $args = array() ) {
		global $wpdb;
		$args     = wp_parse_args(
			$args,
			array(
				'status'     => '',
				'product_id' => 0,
				'limit'      => 20,
				'offset'     => 0,
				'orderby'    => 'created_at',
				'order'      => 'DESC',
			)
		);
		$allowed_orderby = array( 'created_at', 'id', 'status', 'duration' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		$params = array();
		$where  = $this->video_where( $args, $params );
		$sql = 'SELECT * FROM ' . $this->videos_table() . $where . ' ORDER BY ' . $orderby . ' ' . $order . ' LIMIT %d OFFSET %d';
		$params[] = (int) $args['limit'];
		$params[] = (int) $args['offset'];
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
	}

	public function count_videos( array $args = array() ) {
		global $wpdb;
		$params = array();
		$where  = $this->video_where( $args, $params );
		$sql = 'SELECT COUNT(*) FROM ' . $this->videos_table() . $where;
		if ( $params ) {
			return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
		}
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * WHERE clause shared by list_videos(), count_videos() and status_counts().
	 *
	 * @param array $args   status (one or many), product_id, product_ids, since.
	 * @param array $params Receives the values to prepare.
	 * @return string
	 */
	private function video_where( array $args, array &$params ) {
		$where = ' WHERE 1=1 ';
		if ( ! empty( $args['status'] ) ) {
			$statuses = array_values( (array) $args['status'] );
			$where   .= ' AND status IN (' . implode( ',', array_fill( 0, count( $statuses ), '%s' ) ) . ')';
			$params   = array_merge( $params, $statuses );
		}
		if ( ! empty( $args['product_id'] ) ) {
			$where   .= ' AND product_id = %d';
			$params[] = (int) $args['product_id'];
		}
		if ( ! empty( $args['product_ids'] ) ) {
			$ids    = array_map( 'intval', (array) $args['product_ids'] );
			$where .= ' AND product_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')';
			$params = array_merge( $params, $ids );
		}
		if ( ! empty( $args['since'] ) ) {
			$where   .= ' AND created_at >= %s';
			$params[] = $args['since'];
		}
		return $where;
	}

	/**
	 * Number of videos per status.
	 *
	 * @param array $args Same filters as count_videos().
	 * @return array<string,int>
	 */
	public function status_counts( array $args = array() ) {
		global $wpdb;
		$params = array();
		$sql    = 'SELECT status, COUNT(*) AS total FROM ' . $this->videos_table() . $this->video_where( $args, $params ) . ' GROUP BY status';
		$rows   = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );
		$out    = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['status'] ] = (int) $row['total'];
		}
		return $out;
	}

	public function latest_for_product( $product_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->videos_table() . ' WHERE product_id = %d ORDER BY id DESC LIMIT 1', (int) $product_id ), ARRAY_A );
	}

	/**
	 * Delete every failed video. Failed jobs never have a file to clean up.
	 *
	 * @return int Rows deleted.
	 */
	public function delete_failed() {
		global $wpdb;
		return (int) $wpdb->delete( $this->videos_table(), array( 'status' => 'failed' ) );
	}

	/**
	 * Jobs still processing long after any provider should have finished.
	 *
	 * @param int $hours Age in hours.
	 * @return int
	 */
	public function count_stuck( $hours = 2 ) {
		global $wpdb;
		$before = gmdate( 'Y-m-d H:i:s', time() - (int) $hours * HOUR_IN_SECONDS );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $this->videos_table() . " WHERE status = 'processing' AND updated_at < %s", $before ) );
	}

	public function videos_per_day( $days = 7 ) {
		global $wpdb;
		$days  = max( 1, (int) $days );
		$since = gmdate( 'Y-m-d 00:00:00', strtotime( '-' . ( $days - 1 ) . ' days' ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT DATE(created_at) AS day, COUNT(*) AS total FROM ' . $this->videos_table() . ' WHERE created_at >= %s GROUP BY DATE(created_at)',
				$since
			),
			ARRAY_A
		);
		$out   = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$d        = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$out[ $d ] = 0;
		}
		foreach ( $rows as $r ) {
			$out[ $r['day'] ] = (int) $r['total'];
		}
		return $out;
	}
}
