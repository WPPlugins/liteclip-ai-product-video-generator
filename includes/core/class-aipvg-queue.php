<?php
/**
 * Action Scheduler queue wrapper. Falls back to wp-cron if Action Scheduler is unavailable.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

use AIPVG\Free\Plugin;

defined( 'ABSPATH' ) || exit;

class Queue {

	const HOOK_PROCESS = 'aipvg_process_video_job';
	const HOOK_POLL    = 'aipvg_poll_video_status';
	const HOOK_SWEEP   = 'aipvg_free_sweep';
	const GROUP        = 'aipvg';
	const CHUNK_SIZE   = 5;

	public function register_hooks() {
		add_action( self::HOOK_PROCESS, array( $this, 'process_job' ), 10, 1 );
		add_action( self::HOOK_POLL, array( $this, 'poll_status' ), 10, 1 );
	}

	public function enqueue_process( $video_id, $delay = 0 ) {
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + (int) $delay, self::HOOK_PROCESS, array( (int) $video_id ), self::GROUP );
		} else {
			wp_schedule_single_event( time() + (int) $delay, self::HOOK_PROCESS, array( (int) $video_id ) );
		}
	}

	public function enqueue_poll( $video_id, $delay = 30 ) {
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + (int) $delay, self::HOOK_POLL, array( (int) $video_id ), self::GROUP );
		} else {
			wp_schedule_single_event( time() + (int) $delay, self::HOOK_POLL, array( (int) $video_id ) );
		}
	}

	/**
	 * Schedule the next small batch of a job that walks through many products.
	 *
	 * @param string $job   'theme_sync' or 'purge'.
	 * @param bool   $force Schedule even when a batch is already waiting or running. The running
	 *                      batch asks for its own successor this way.
	 */
	public function enqueue_sweep( $job, $force = false ) {
		$args = array( (string) $job );
		if ( function_exists( 'as_schedule_single_action' ) ) {
			if ( $force || ! function_exists( 'as_has_scheduled_action' ) || ! as_has_scheduled_action( self::HOOK_SWEEP, $args, self::GROUP ) ) {
				as_schedule_single_action( time(), self::HOOK_SWEEP, $args, self::GROUP );
			}
		} elseif ( $force || ! wp_next_scheduled( self::HOOK_SWEEP, $args ) ) {
			wp_schedule_single_event( time(), self::HOOK_SWEEP, $args );
		}
	}

	public function process_job( $video_id ) {
		Plugin::instance()->video_generator->run( (int) $video_id );
	}

	public function poll_status( $video_id ) {
		Plugin::instance()->video_generator->poll( (int) $video_id );
	}
}
