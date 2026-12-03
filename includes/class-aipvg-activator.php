<?php
/**
 * Plugin activation handler — DB tables and default options.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free;

defined( 'ABSPATH' ) || exit;

class Activator {

	public static function activate() {
		self::create_tables();
		self::seed_defaults();
		do_action( 'aipvg_free_activated' );
	}

	/**
	 * Updating the plugin does not run the activation hook, so the tables and the stored
	 * version are brought up to date here. Runs on `init`, once per new version.
	 */
	public static function maybe_upgrade() {
		$stored = (string) get_option( 'aipvg_free_db_version', '0' );
		if ( version_compare( $stored, AIPVG_FREE_VERSION, '>=' ) ) {
			return;
		}
		self::create_tables();
		// Saving the keys again seals any that were stored before encryption was added.
		$providers = get_option( 'aipvg_free_providers' );
		if ( is_array( $providers ) ) {
			update_option( 'aipvg_free_providers', $providers, false );
		}
		// Read on every request, so it is loaded with the other autoloaded options instead of by a query of its own.
		update_option( 'aipvg_free_db_version', AIPVG_FREE_VERSION, true );
	}

	public static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$videos          = $wpdb->prefix . 'aipvg_videos';
		$logs            = $wpdb->prefix . 'aipvg_logs';

		$videos_sql = "CREATE TABLE {$videos} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			provider VARCHAR(64) NOT NULL DEFAULT '',
			status VARCHAR(32) NOT NULL DEFAULT 'pending',
			job_reference VARCHAR(191) NOT NULL DEFAULT '',
			source_image_ids TEXT NOT NULL,
			prompt TEXT NOT NULL,
			duration TINYINT UNSIGNED NOT NULL DEFAULT 10,
			video_url TEXT NOT NULL,
			attachment_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			thumbnail_url TEXT NOT NULL,
			error_message TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		$logs_sql = "CREATE TABLE {$logs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			level VARCHAR(16) NOT NULL DEFAULT 'info',
			context VARCHAR(64) NOT NULL DEFAULT '',
			message TEXT NOT NULL,
			meta LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY level (level),
			KEY context (context),
			KEY created_at (created_at)
		) {$charset_collate};";

		// Also runs on `init` after an update, a request in which dbDelta() is not loaded.
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		dbDelta( $videos_sql );
		dbDelta( $logs_sql );
	}

	private static function seed_defaults() {
		$defaults = array(
			'general'    => array(
				'default_provider' => 'runwayml',
			),
			'watermark'  => array(
				'enabled'  => 0, // wp.org guideline 10 — credits must default to off.
				'text'     => '',
				'opacity'  => 80,
				'color'    => '#FFFFFF',
				'font_size'=> 18,
			),
			'providers'  => array(
				'runwayml' => array( 'api_key' => '' ),
			),
		);
		foreach ( $defaults as $group => $values ) {
			$option = 'aipvg_free_' . $group;
			if ( false === get_option( $option ) ) {
				add_option( $option, $values, '', false );
			}
		}

		if ( false === get_option( 'aipvg_free_db_version' ) ) {
			add_option( 'aipvg_free_db_version', AIPVG_FREE_VERSION, '', true );
		}
	}
}
