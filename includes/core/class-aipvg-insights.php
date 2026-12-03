<?php
/**
 * Read-only figures for the dashboard and the System Status tab.
 *
 * @package AIPVG_Free
 *
 * phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
 */

namespace AIPVG\Free\Core;

use AIPVG\Free\Plugin;

defined( 'ABSPATH' ) || exit;

class Insights {

	/**
	 * How many published products have a video.
	 *
	 * @return array{total:int,with:int,without:int,percent:int}
	 */
	public function coverage() {
		$counts = wp_count_posts( 'product' );
		$total  = (int) ( $counts->publish ?? 0 );
		$query  = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => WooCommerce::META_VIDEO_URL,
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);
		$with   = min( $total, (int) $query->found_posts );
		return array(
			'total'   => $total,
			'with'    => $with,
			'without' => $total - $with,
			'percent' => $total ? (int) floor( $with * 100 / $total ) : 0,
		);
	}

	/**
	 * Published products with no video yet, newest first.
	 *
	 * @param int $limit    Maximum to return.
	 * @param int $category Limit to this product category id.
	 * @return int[]
	 */
	public function missing_products( $limit = 5, $category = 0 ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $limit,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => WooCommerce::META_VIDEO_URL,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => WooCommerce::META_VIDEO_URL,
					'value' => '',
				),
			),
		);
		if ( $category ) {
			$args['tax_query'] = $this->category_filter( $category ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		return array_map( 'intval', get_posts( $args ) );
	}

	private function category_filter( $category ) {
		return array(
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => (int) $category,
			),
		);
	}

	/**
	 * The dashboard's getting-started list.
	 *
	 * @return array<int,array{label:string,done:bool,url:string,action:string}>
	 */
	public function setup_steps() {
		$plugin   = Plugin::instance();
		$settings = admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-settings' );
		$generate = admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-generate' );
		$coverage = $this->coverage();

		$steps = array(
			array(
				'label'  => __( 'Make your first video from a template', 'liteclip-ai-product-video-generator' ),
				'done'   => $plugin->db->count_videos( array( 'status' => 'completed' ) ) > 0,
				'url'    => $generate,
				'action' => __( 'Generate', 'liteclip-ai-product-video-generator' ),
			),
			array(
				'label'  => __( 'Choose how videos appear on product pages', 'liteclip-ai-product-video-generator' ),
				'done'   => (bool) get_option( 'aipvg_free_display' ),
				'url'    => $settings . '&tab=display',
				'action' => __( 'Choose', 'liteclip-ai-product-video-generator' ),
			),
			array(
				'label'  => __( 'Give every product a video', 'liteclip-ai-product-video-generator' ),
				'done'   => $coverage['total'] > 0 && 0 === $coverage['without'],
				'url'    => $generate,
				'action' => __( 'Continue', 'liteclip-ai-product-video-generator' ),
			),
		);
		return $steps;
	}

	private function saved_provider_keys() {
		$count = 0;
		foreach ( (array) get_option( 'aipvg_free_providers', array() ) as $row ) {
			foreach ( (array) $row as $field => $value ) {
				if ( 'model' !== $field && '' !== trim( (string) $value ) ) {
					++$count;
					break;
				}
			}
		}
		return $count;
	}

	/**
	 * Health checks for the System Status tab. `good` needs no action, `warn` might.
	 *
	 * @return array<int,array{label:string,value:string,state:string,help:string}>
	 */
	public function checks() {
		$plugin  = Plugin::instance();
		$uploads = wp_get_upload_dir();
		$keys    = $this->saved_provider_keys();
		$failed  = $plugin->db->count_videos( array( 'status' => 'failed' ) );
		$stuck   = $plugin->db->count_stuck();
		$queue   = function_exists( 'as_schedule_single_action' );

		$checks = array(
			$this->check( __( 'Plugin version', 'liteclip-ai-product-video-generator' ), AIPVG_FREE_VERSION, true ),
			$this->check( __( 'WordPress', 'liteclip-ai-product-video-generator' ), get_bloginfo( 'version' ), true ),
			$this->check( __( 'WooCommerce', 'liteclip-ai-product-video-generator' ), defined( 'WC_VERSION' ) ? WC_VERSION : __( 'Not active', 'liteclip-ai-product-video-generator' ), defined( 'WC_VERSION' ) ),
			$this->check( __( 'PHP', 'liteclip-ai-product-video-generator' ), PHP_VERSION, version_compare( PHP_VERSION, AIPVG_FREE_MIN_PHP, '>=' ) ),
			$this->check(
				__( 'Background jobs', 'liteclip-ai-product-video-generator' ),
				$queue ? __( 'Action Scheduler', 'liteclip-ai-product-video-generator' ) : __( 'WP-Cron', 'liteclip-ai-product-video-generator' ),
				$queue || ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ),
				__( 'WP-Cron is switched off and Action Scheduler is missing, so queued videos will not run. Update WooCommerce or set up a real cron job.', 'liteclip-ai-product-video-generator' )
			),
			$this->check(
				__( 'Uploads folder', 'liteclip-ai-product-video-generator' ),
				wp_is_writable( $uploads['basedir'] ) ? __( 'Writable', 'liteclip-ai-product-video-generator' ) : __( 'Not writable', 'liteclip-ai-product-video-generator' ),
				wp_is_writable( $uploads['basedir'] ),
				__( 'Finished videos are saved to the Media Library, so WordPress must be able to write to the uploads folder.', 'liteclip-ai-product-video-generator' )
			),
			$this->check(
				__( 'Server', 'liteclip-ai-product-video-generator' ),
				php_uname( 's' ) . ' ' . php_uname( 'm' ),
				true
			),
			$this->check(
				__( 'Video engine', 'liteclip-ai-product-video-generator' ),
				__( 'Your browser', 'liteclip-ai-product-video-generator' ),
				true
			),
			$this->check(
				__( 'Provider API keys', 'liteclip-ai-product-video-generator' ),
				(string) $keys,
				$keys > 0 || 'ai' !== MicroVideo::settings()['default_mode'],
				__( 'AI is your default way of making videos, but no key is saved. Add one on the API Keys tab, or make templates the default.', 'liteclip-ai-product-video-generator' )
			),
			$this->check(
				__( 'Stuck jobs', 'liteclip-ai-product-video-generator' ),
				(string) $stuck,
				0 === $stuck,
				__( 'These have been processing for over two hours. Check that background jobs run, then delete them in the Video Library and try again.', 'liteclip-ai-product-video-generator' )
			),
			$this->check(
				__( 'Failed videos', 'liteclip-ai-product-video-generator' ),
				(string) $failed,
				0 === $failed,
				__( 'Open the Video Library to read each reason and retry.', 'liteclip-ai-product-video-generator' )
			),
		);
		return $checks;
	}

	private function check( $label, $value, $good, $help = '' ) {
		return array(
			'label' => $label,
			'value' => (string) $value,
			'state' => $good ? 'good' : 'warn',
			'help'  => $good ? '' : $help,
		);
	}

	/**
	 * Plain-text report to paste into a support request. It never includes API keys.
	 *
	 * @param array $checks Result of checks().
	 * @return string
	 */
	public function report( array $checks ) {
		$lines = array( 'LiteClip AI Product Video Generator — ' . AIPVG_FREE_SLUG );
		foreach ( $checks as $check ) {
			$lines[] = $check['label'] . ': ' . $check['value'] . ( 'good' === $check['state'] ? '' : ' (check)' );
		}
		return implode( "\n", $lines );
	}
}
