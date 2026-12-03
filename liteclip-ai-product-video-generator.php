<?php
/**
 * Plugin Name:       LiteClip AI Product Video Generator
 * Plugin URI:        https://excesspronet.com/ai-product-video-generator-free/
 * Description:       Light micro videos made from your WooCommerce product images with ready-made templates and no AI costs, attached to each product automatically. Optional AI videos through RunwayML.
 * Version:           2.0.4
 * Author:            Excess Pro Net LLC
 * Author URI:        https://excesspronet.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       liteclip-ai-product-video-generator
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package AIPVG_Free
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'AIPVG_FREE_VERSION' ) ) {
	// The copy installed under this plugin's earlier name is active and loaded first. Stay idle,
	// say so on the Plugins screen, and keep the shop's data safe if that copy is deleted.
	if ( ! class_exists( 'AIPVG\\Free\\LegacyCopy', false ) ) {
		require_once __DIR__ . '/includes/class-aipvg-legacy-copy.php';
		AIPVG\Free\LegacyCopy::register_hooks( true );
	}
	return;
}

define( 'AIPVG_FREE_VERSION', '2.0.4' );
define( 'AIPVG_FREE_FILE', __FILE__ );
define( 'AIPVG_FREE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AIPVG_FREE_URL', plugin_dir_url( __FILE__ ) );
define( 'AIPVG_FREE_BASENAME', plugin_basename( __FILE__ ) );
define( 'AIPVG_FREE_SLUG', 'liteclip-ai-product-video-generator' );
define( 'AIPVG_FREE_MENU_SLUG', 'aipvg' );
define( 'AIPVG_FREE_MIN_PHP', '8.1' );
define( 'AIPVG_FREE_MIN_WP', '6.4' );
define( 'AIPVG_FREE_UPGRADE_URL', 'https://excesspronet.com/plugins/ai-product-video-generator/#pricing' );
// Length, in seconds, of the videos this plugin makes.
define( 'AIPVG_FREE_DURATION', 5 );

// Defer to pro plugin if it is active.
if ( in_array( 'ai-product-video-generator-pro/ai-product-video-generator-pro.php', (array) get_option( 'active_plugins', array() ), true )
	|| ( is_multisite() && array_key_exists( 'ai-product-video-generator-pro/ai-product-video-generator-pro.php', (array) get_site_option( 'active_sitewide_plugins', array() ) ) ) ) {
	return;
}

/**
 * Whether this server can run the plugin.
 *
 * Nothing is switched off here. WordPress itself refuses to activate the plugin on an older PHP
 * ("Requires PHP") or without WooCommerce ("Requires Plugins"). Should the server change later,
 * the plugin stays idle and says why to the people who can do something about it, on the
 * Plugins screen only.
 *
 * A closure, not a named function: PHP declares a file's named functions before it runs the
 * file's first line, so the check at the top could not stop a copy of this plugin under its
 * earlier folder name from colliding with it.
 */
$aipvg_free_environment_ok = static function () {
	$problem = '';
	if ( version_compare( PHP_VERSION, AIPVG_FREE_MIN_PHP, '<' ) ) {
		$problem = 'php';
	} elseif ( ! function_exists( 'WC' ) ) {
		$problem = 'woocommerce';
	}
	if ( '' === $problem ) {
		return true;
	}
	add_action(
		'admin_notices',
		static function () use ( $problem ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			if ( 'php' === $problem ) {
				$message = sprintf(
					/* translators: 1: required PHP version, 2: current PHP version */
					__( 'LiteClip AI Product Video Generator needs PHP %1$s or higher. This site runs PHP %2$s, so the plugin is not running.', 'liteclip-ai-product-video-generator' ),
					AIPVG_FREE_MIN_PHP,
					PHP_VERSION
				);
			} else {
				$message = __( 'LiteClip AI Product Video Generator needs WooCommerce to be active, so the plugin is not running.', 'liteclip-ai-product-video-generator' );
			}
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
		}
	);
	return false;
};

require_once AIPVG_FREE_DIR . 'includes/class-aipvg-autoloader.php';
AIPVG\Free\Autoloader::register();
// API keys are stored encrypted; this opens them on read and seals them on save.
AIPVG\Free\Core\Secrets::register_hooks();
// Deleting the copy installed under the plugin's earlier name must not erase this one's data.
AIPVG\Free\LegacyCopy::register_hooks();

register_activation_hook( __FILE__, array( 'AIPVG\\Free\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AIPVG\\Free\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () use ( $aipvg_free_environment_ok ) {
		// WordPress 4.6+ auto-loads the textdomain for wordpress.org-hosted plugins,
		// so we skip the now-discouraged load_plugin_textdomain() call.
		if ( ! $aipvg_free_environment_ok() ) {
			return;
		}
		AIPVG\Free\Plugin::instance()->boot();
	},
	20
);

// HPOS / WooCommerce custom order tables compatibility.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
