<?php
/**
 * Looks after a shop that still has this plugin under its earlier name.
 *
 * Up to version 2.0.1 the plugin was distributed as "AI Product Video Generator" in the folder
 * ai-product-video-generator-free. That copy and this one use the same settings and the same
 * videos table, so:
 *
 * - while the earlier copy is active it loads first and this one stays idle; a note on the
 *   Plugins screen says so;
 * - deleting the earlier copy runs its uninstall routine, which would erase the settings and
 *   the video library this plugin is using. While that routine runs, its two DROP TABLE
 *   statements are left out, and the settings are copied just before and put back straight after.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free;

defined( 'ABSPATH' ) || exit;

class LegacyCopy {

	/** Main file of the earlier copy. */
	const BASENAME = 'ai-product-video-generator-free/ai-product-video-generator-free.php';

	/** What the earlier copy's uninstall routine erases. */
	const OPTIONS = array(
		'aipvg_free_general',
		'aipvg_free_theme_sync',
		'aipvg_free_watermark',
		'aipvg_free_providers',
		'aipvg_free_display',
		'aipvg_free_db_version',
	);
	const TABLES  = array( 'aipvg_videos', 'aipvg_logs' );

	/** @var array<int,array<string,mixed>> Saved settings, by site id. */
	private static $kept = array();

	/** @var bool True while the earlier copy's uninstall routine runs. */
	private static $aside = false;

	/**
	 * @param bool $earlier_copy_runs True when the earlier copy is active and this plugin is idle.
	 */
	public static function register_hooks( $earlier_copy_runs = false ) {
		add_action( 'pre_uninstall_plugin', array( __CLASS__, 'put_aside' ) );
		add_action( 'delete_plugin', array( __CLASS__, 'put_back' ) );
		if ( $earlier_copy_runs ) {
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		}
	}

	/**
	 * Whether the earlier copy's files are on this site.
	 */
	public static function is_installed() {
		return file_exists( WP_PLUGIN_DIR . '/' . self::BASENAME );
	}

	/**
	 * Tells an administrator, on the Plugins screen, why this plugin is not running yet.
	 * The note goes away by itself once the earlier copy is deactivated.
	 */
	public static function notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'LiteClip AI Product Video Generator is not running yet, because its earlier copy, "AI Product Video Generator", is still active. Deactivate that earlier copy and LiteClip takes over with the same videos and settings. You can then delete the earlier copy.', 'liteclip-ai-product-video-generator' )
		);
	}

	/**
	 * Runs just before a plugin's uninstall routine.
	 *
	 * @param string $plugin Plugin being deleted.
	 */
	public static function put_aside( $plugin ) {
		if ( self::BASENAME !== $plugin || self::$aside ) {
			return;
		}
		self::$aside = true;
		// WordPress fires delete_plugin straight after the uninstall routine. Tools that delete a
		// plugin another way (WP-CLI) may not, so the end of the request is the safety net.
		add_action( 'shutdown', array( __CLASS__, 'restore' ), 0 );
		add_filter( 'query', array( __CLASS__, 'keep_tables' ) );
		self::each_site(
			function () {
				$rows = array();
				foreach ( self::OPTIONS as $name ) {
					$value = get_option( $name, null );
					if ( null !== $value ) {
						$rows[ $name ] = $value;
					}
				}
				self::$kept[ get_current_blog_id() ] = $rows;
			}
		);
	}

	/**
	 * Runs straight after the uninstall routine, before the files are removed.
	 *
	 * @param string $plugin Plugin being deleted.
	 */
	public static function put_back( $plugin ) {
		if ( self::BASENAME === $plugin ) {
			self::restore();
		}
	}

	/**
	 * Puts the settings back and stops guarding the tables. Does nothing when nothing was put aside.
	 */
	public static function restore() {
		if ( ! self::$aside ) {
			return;
		}
		self::$aside = false;
		remove_filter( 'query', array( __CLASS__, 'keep_tables' ) );
		self::each_site(
			function () {
				$rows = self::$kept[ get_current_blog_id() ] ?? array();
				foreach ( $rows as $name => $value ) {
					// Saved through the options API, so an API key is sealed again on the way in.
					update_option( $name, $value );
				}
				unset( self::$kept[ get_current_blog_id() ] );
			}
		);
	}

	/**
	 * Leaves out the statement that drops one of this plugin's tables, while the earlier copy's
	 * uninstall routine runs. Every other statement passes unchanged.
	 *
	 * @param string $query SQL about to run.
	 * @return string
	 */
	public static function keep_tables( $query ) {
		global $wpdb;
		if ( ! self::$aside || ! is_string( $query ) || false === stripos( $query, 'DROP TABLE' ) ) {
			return $query;
		}
		$tables = implode( '|', array_map( 'preg_quote', self::TABLES ) );
		if ( preg_match( '/^\s*DROP\s+TABLE\s+(IF\s+EXISTS\s+)?' . preg_quote( $wpdb->prefix, '/' ) . '(' . $tables . ')\s*;?\s*$/i', $query ) ) {
			return 'SELECT 1';
		}
		return $query;
	}

	/**
	 * Runs a callback on this site, or on every site of a network, as the earlier copy's
	 * uninstall routine does.
	 *
	 * @param callable $work Callback.
	 */
	private static function each_site( callable $work ) {
		if ( is_multisite() && ! wp_is_large_network() ) {
			foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				$work();
				restore_current_blog();
			}
			return;
		}
		$work();
	}
}
