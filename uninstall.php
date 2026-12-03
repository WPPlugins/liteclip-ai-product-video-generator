<?php
/**
 * Uninstall handler — runs when the user deletes the plugin from the WP admin.
 * Removes the plugin's options (the saved API key among them), its database tables, transients
 * and its own bookkeeping. The videos themselves are the shop's content: the files stay in the
 * Media Library and stay attached to their products.
 *
 * Plugin Check note: this file unavoidably drops plugin-owned tables and runs
 * cleanup queries that bypass caching — by design.
 *
 * @package AIPVG_Free
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'aipvg_free_uninstall_this_site' ) ) {
	/**
	 * Removes this plugin's data from the current site.
	 */
	function aipvg_free_uninstall_this_site() {
		global $wpdb;

		$aipvg_free_options = array(
			'aipvg_free_general',
			'aipvg_free_theme_sync',
			'aipvg_free_purge_offset',
			'aipvg_free_watermark',
			'aipvg_free_providers',
			'aipvg_free_display',
			'aipvg_free_db_version',
		);
		foreach ( $aipvg_free_options as $aipvg_free_opt ) {
			delete_option( $aipvg_free_opt );
			delete_site_option( $aipvg_free_opt );
		}

		// The "hide this message" choice of each user.
		delete_metadata( 'user', 0, 'aipvg_free_hide_upsell_banner', '', true );

		// Remove the per-product and global rate-limiter transients.
		delete_transient( 'aipvg_rl_global' );
		$aipvg_free_transients = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_aipvg_rl_p_%',
				'_transient_timeout_aipvg_rl_p_%'
			)
		);
		foreach ( (array) $aipvg_free_transients as $aipvg_free_name ) {
			// Through the options API, so the option cache is cleared too.
			delete_option( $aipvg_free_name );
		}

		// The videos and logs tables are shared with the Pro edition. Upgrading deactivates this
		// plugin and people then delete it, so keep them while Pro is still installed — otherwise
		// deleting the free plugin would wipe the Pro video library.
		if ( ! file_exists( WP_PLUGIN_DIR . '/ai-product-video-generator-pro/ai-product-video-generator-pro.php' ) ) {
			// A note to self on videos still waiting to be made lighter. Pro uses it too.
			delete_metadata( 'post', 0, '_aipvg_light_pending', '', true );
			$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'aipvg_videos' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'aipvg_logs' );   // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
}

if ( file_exists( WP_PLUGIN_DIR . '/ai-product-video-generator-free/ai-product-video-generator-free.php' ) ) {
	// The copy installed under this plugin's earlier name is still here and uses the same
	// settings and videos, so nothing is removed.
	return;
}

if ( is_multisite() && ! wp_is_large_network() ) {
	// Each site of a network has its own options and tables.
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $aipvg_free_site_id ) {
		switch_to_blog( (int) $aipvg_free_site_id );
		aipvg_free_uninstall_this_site();
		restore_current_blog();
	}
} else {
	aipvg_free_uninstall_this_site();
}
