<?php
/**
 * Plugin deactivation — cancel the plugin's scheduled jobs.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free;

defined( 'ABSPATH' ) || exit;

class Deactivator {

	public static function deactivate() {
		$hooks = array( 'aipvg_process_video_job', 'aipvg_poll_video_status', 'aipvg_free_sweep' );
		foreach ( $hooks as $hook ) {
			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( $hook );
			}
			// The same jobs go through WP-Cron on a site without Action Scheduler.
			wp_unschedule_hook( $hook );
		}
		do_action( 'aipvg_free_deactivated' );
	}
}
