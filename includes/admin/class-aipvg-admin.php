<?php
/**
 * Admin bootstrap — registers the menu, enqueues plugin-scoped assets, and dispatches view rendering.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Admin;

use AIPVG\Free\Plugin;

defined( 'ABSPATH' ) || exit;

class Admin {

	const CAPABILITY = 'manage_woocommerce';

	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		// The settings screens open for shop managers, so their Save button has to work for them too.
		add_filter( 'option_page_capability_aipvg_free_settings', array( $this, 'settings_capability' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_aipvg_generate_video', array( $this, 'ajax_generate_video' ) );
		add_action( 'wp_ajax_aipvg_delete_video', array( $this, 'ajax_delete_video' ) );
		add_action( 'wp_ajax_aipvg_search_products', array( $this, 'ajax_search_products' ) );
		add_action( 'wp_ajax_aipvg_retry_video', array( $this, 'ajax_retry_video' ) );
		add_action( 'wp_ajax_aipvg_clear_failed', array( $this, 'ajax_clear_failed' ) );
	}

	public function register_menu() {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- add_menu_page() takes an SVG icon as a base64 data URI; the SVG is the plain string in menu_icon_svg().
		$icon = 'data:image/svg+xml;base64,' . base64_encode( $this->menu_icon_svg() );

		add_menu_page(
			__( 'Product Videos', 'liteclip-ai-product-video-generator' ),
			__( 'Product Videos', 'liteclip-ai-product-video-generator' ),
			self::CAPABILITY,
			AIPVG_FREE_MENU_SLUG,
			array( $this, 'render_dashboard' ),
			$icon,
			58
		);
		add_submenu_page( AIPVG_FREE_MENU_SLUG, __( 'Dashboard', 'liteclip-ai-product-video-generator' ), __( 'Dashboard', 'liteclip-ai-product-video-generator' ), self::CAPABILITY, AIPVG_FREE_MENU_SLUG, array( $this, 'render_dashboard' ) );
		add_submenu_page( AIPVG_FREE_MENU_SLUG, __( 'Generate Videos', 'liteclip-ai-product-video-generator' ), __( 'Generate Videos', 'liteclip-ai-product-video-generator' ), self::CAPABILITY, AIPVG_FREE_MENU_SLUG . '-generate', array( $this, 'render_generate' ) );
		add_submenu_page( AIPVG_FREE_MENU_SLUG, __( 'Video Library', 'liteclip-ai-product-video-generator' ), __( 'Video Library', 'liteclip-ai-product-video-generator' ), self::CAPABILITY, AIPVG_FREE_MENU_SLUG . '-library', array( $this, 'render_library' ) );
		add_submenu_page( AIPVG_FREE_MENU_SLUG, __( 'Settings', 'liteclip-ai-product-video-generator' ), __( 'Settings', 'liteclip-ai-product-video-generator' ), self::CAPABILITY, AIPVG_FREE_MENU_SLUG . '-settings', array( $this, 'render_settings' ) );
		add_submenu_page( AIPVG_FREE_MENU_SLUG, __( 'About Pro', 'liteclip-ai-product-video-generator' ), __( 'About Pro', 'liteclip-ai-product-video-generator' ), self::CAPABILITY, AIPVG_FREE_MENU_SLUG . '-upgrade', array( $this, 'render_upgrade' ) );
	}

	private function menu_icon_svg() {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#a7aaad"><path d="M3 3h14v2h-2v2h2v2h-2v2h2v2h-2v2h2v2H3v-2h2v-2H3v-2h2v-2H3V9h2V7H3V5h2V3H3zm4 2v10l8-5z"/></svg>';
	}

	public function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && false !== strpos( (string) $screen->id, AIPVG_FREE_MENU_SLUG );
	}

	public function enqueue_assets( $hook ) {
		if ( ! $this->is_plugin_screen() ) {
			return;
		}
		wp_enqueue_style(
			'aipvg-admin',
			AIPVG_FREE_URL . 'assets/css/admin.css',
			array(),
			AIPVG_FREE_VERSION
		);
		wp_enqueue_script(
			'aipvg-admin',
			AIPVG_FREE_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			AIPVG_FREE_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_localize_script(
			'aipvg-admin',
			'AIPVG',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'aipvg_admin' ),
				'i18n'     => array(
					'confirm_delete' => __( 'Delete this video? It is also removed from the product page and the Media Library.', 'liteclip-ai-product-video-generator' ),
					'generating'     => __( 'Queueing video…', 'liteclip-ai-product-video-generator' ),
					'queued'         => __( 'Video queued for generation.', 'liteclip-ai-product-video-generator' ),
					'error'          => __( 'Something went wrong.', 'liteclip-ai-product-video-generator' ),
					'testing'        => __( 'Testing connection…', 'liteclip-ai-product-video-generator' ),
					'connected'      => __( 'Connected', 'liteclip-ai-product-video-generator' ),
					'failed'         => __( 'Failed', 'liteclip-ai-product-video-generator' ),
					'copied'               => __( 'Copied', 'liteclip-ai-product-video-generator' ),
					'retry'                => __( 'Retry', 'liteclip-ai-product-video-generator' ),
					'confirm_clear_failed' => __( 'Delete all failed videos?', 'liteclip-ai-product-video-generator' ),
					'chart_label'          => __( 'Videos', 'liteclip-ai-product-video-generator' ),
				),
			)
		);
		wp_enqueue_script(
			'aipvg-admin-extras',
			AIPVG_FREE_URL . 'assets/js/admin-extras.js',
			array( 'aipvg-admin' ),
			AIPVG_FREE_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		// Deferred scripts run in the order they are printed, so each one still finds what it depends on.
		$deferred = array(
			'strategy'  => 'defer',
			'in_footer' => true,
		);
		wp_enqueue_script( 'aipvg-mp4-muxer', AIPVG_FREE_URL . 'assets/vendor/mp4-muxer/mp4-muxer.js', array(), '5.2.2', $deferred );
		wp_enqueue_script( 'aipvg-micro', AIPVG_FREE_URL . 'assets/js/micro-video.js', array( 'aipvg-mp4-muxer' ), AIPVG_FREE_VERSION, $deferred );
		wp_enqueue_script( 'aipvg-micro-ui', AIPVG_FREE_URL . 'assets/js/micro-video-ui.js', array( 'jquery', 'aipvg-admin', 'aipvg-micro' ), AIPVG_FREE_VERSION, $deferred );
		wp_localize_script( 'aipvg-micro-ui', 'AIPVG_MICRO', Plugin::instance()->micro->client_config() );
		// Chart only on the top-level dashboard screen. Match the menu slug at the END of the
		// screen id: every submenu id embeds the (translatable) parent menu title, so a title
		// containing a hyphen used to be enough to confuse a "no hyphen means dashboard" test.
		$screen = get_current_screen();
		if ( $screen && AIPVG_FREE_MENU_SLUG === substr( (string) $screen->id, -strlen( AIPVG_FREE_MENU_SLUG ) ) ) {
			wp_enqueue_script(
				'aipvg-chart',
				AIPVG_FREE_URL . 'assets/js/chart.umd.min.js',
				array(),
				'4.6.2',
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}

	/**
	 * The capability that may save this plugin's settings form: the one that opens its screens.
	 *
	 * @return string
	 */
	public function settings_capability() {
		return self::CAPABILITY;
	}

	public function register_settings() {
		register_setting( 'aipvg_free_settings', 'aipvg_free_general', array( 'sanitize_callback' => array( $this, 'sanitize_general' ) ) );
		register_setting( 'aipvg_free_settings', 'aipvg_free_watermark', array( 'sanitize_callback' => array( $this, 'sanitize_watermark' ) ) );
		register_setting( 'aipvg_free_settings', 'aipvg_free_providers', array( 'sanitize_callback' => array( $this, 'sanitize_providers' ) ) );
		register_setting( 'aipvg_free_settings', 'aipvg_free_display', array( 'sanitize_callback' => array( $this, 'sanitize_display' ) ) );
	}

	public function sanitize_general( $input ) {
		// All settings tabs share one option group, and options.php saves every option in the
		// group — passing null for the ones the submitted tab does not contain. Without this,
		// saving the Watermark tab erased the API keys and the General settings.
		if ( null === $input || array() === $input ) {
			return get_option( 'aipvg_free_general', array() );
		}
		$input  = (array) $input;
		$saved  = (array) get_option( 'aipvg_free_general', array() );
		$result = array();
		// A save that leaves one of these out keeps what is saved, like the template fields below.
		$result['default_provider'] = sanitize_key( $input['default_provider'] ?? ( $saved['default_provider'] ?? 'runwayml' ) );
		$result['default_prompt']   = sanitize_textarea_field( (string) ( $input['default_prompt'] ?? ( $saved['default_prompt'] ?? '' ) ) );
		return \AIPVG\Free\Core\MicroVideo::sanitize_settings( $input ) + $result;
	}

	public function sanitize_display( $input ) {
		// See sanitize_general(): options.php passes null for tabs that were not submitted. When
		// the option does not exist yet, add_option() runs this a second time on that empty
		// result, and reading it as a real submission would switch every checkbox off.
		if ( null === $input || array() === $input ) {
			return get_option( 'aipvg_free_display', array() );
		}
		$input     = (array) $input;
		$placement = (string) ( $input['placement'] ?? 'auto' );
		$autoplay  = empty( $input['autoplay'] ) ? 0 : 1;
		return array(
			'placement' => in_array( $placement, array( 'auto', 'below', 'tab', 'manual' ), true ) ? $placement : 'auto',
			'heading'   => mb_substr( sanitize_text_field( (string) ( $input['heading'] ?? '' ) ), 0, 80 ),
			// A video with neither controls nor autoplay could never be started.
			'controls'  => ! empty( $input['controls'] ) || ! $autoplay ? 1 : 0,
			'autoplay'  => $autoplay,
			'loop'      => empty( $input['loop'] ) ? 0 : 1,
			'schema'    => empty( $input['schema'] ) ? 0 : 1,
		);
	}

	public function sanitize_watermark( $input ) {
		// All settings tabs share one option group, and options.php saves every option in the
		// group — passing null for the ones the submitted tab does not contain. Without this,
		// saving the Watermark tab erased the API keys and the General settings.
		if ( null === $input ) {
			return get_option( 'aipvg_free_watermark', array() );
		}
		$input  = (array) $input;
		$result = array(
			'enabled'   => empty( $input['enabled'] ) ? 0 : 1,
			'text'      => sanitize_text_field( $input['text'] ?? '' ),
			'opacity'   => max( 0, min( 100, (int) ( $input['opacity'] ?? 80 ) ) ),
			'color'     => sanitize_hex_color( $input['color'] ?? '#FFFFFF' ) ?: '#FFFFFF',
			'font_size' => max( 8, min( 96, (int) ( $input['font_size'] ?? 18 ) ) ),
		);
		return $result;
	}

	public function sanitize_providers( $input ) {
		// All settings tabs share one option group, and options.php saves every option in the
		// group — passing null for the ones the submitted tab does not contain. Without this,
		// saving the Watermark tab erased the API keys and the General settings.
		if ( null === $input ) {
			return get_option( 'aipvg_free_providers', array() );
		}
		$input  = (array) $input;
		$saved  = (array) get_option( 'aipvg_free_providers', array() );
		$result = array();
		foreach ( $input as $key => $value ) {
			$key   = sanitize_key( $key );
			$value = (array) $value;
			$typed = \AIPVG\Free\Core\Secrets::clean( $value['api_key'] ?? '' );
			// The saved key is never printed in the form, so an empty box means "keep it".
			if ( '' === $typed && empty( $value['clear'] ) ) {
				$typed = (string) ( $saved[ $key ]['api_key'] ?? '' );
			}
			$result[ $key ] = array( 'api_key' => $typed );
		}
		return $result;
	}

	private function require_capability() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'liteclip-ai-product-video-generator' ) );
		}
	}

	public function render_dashboard() {
		$this->require_capability();
		$db     = Plugin::instance()->db;
		$totals = array(
			'completed'  => $db->count_videos( array( 'status' => 'completed' ) ),
			// The card is labelled "Processing": a job is `pending` only until the queue picks it up.
			'pending'    => $db->count_videos( array( 'status' => 'pending' ) ) + $db->count_videos( array( 'status' => 'processing' ) ),
			'failed'     => $db->count_videos( array( 'status' => 'failed' ) ),
			'storage'    => Plugin::instance()->micro->storage(),
			'this_month' => $db->count_videos( array( 'since' => gmdate( 'Y-m-01 00:00:00' ) ) ),
		);
		$series = $db->videos_per_day( 7 );
		$insights = Plugin::instance()->insights;
		$coverage = $insights->coverage();
		$steps    = $insights->setup_steps();
		$missing  = $insights->missing_products( 5 );
		$recent   = $db->list_videos( array( 'limit' => 5 ) );
		include AIPVG_FREE_DIR . 'includes/admin/views/view-dashboard.php';
	}

	public function render_generate() {
		$this->require_capability();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation parameter, no action performed.
		$preselect_product = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0;
		$micro_settings    = \AIPVG\Free\Core\MicroVideo::settings();
		include AIPVG_FREE_DIR . 'includes/admin/views/view-generate.php';
	}

	public function render_library() {
		$this->require_capability();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filter parameters.
		$status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$page_num = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$db   = Plugin::instance()->db;
		$args = array();
		if ( '' !== $search ) {
			$ids = ctype_digit( $search )
				? array( (int) $search )
				: get_posts(
					array(
						'post_type'      => 'product',
						'post_status'    => 'any',
						's'              => $search,
						'posts_per_page' => 200,
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
			// Nothing matched: filter on an id no product has, so the library shows nothing.
			$args['product_ids'] = $ids ?: array( 0 );
		}
		$counts = $db->status_counts( $args );
		if ( 'active' === $status ) {
			$args['status'] = array( 'pending', 'processing' );
		} elseif ( in_array( $status, array( 'completed', 'failed', 'scheduled' ), true ) ) {
			$args['status'] = $status;
		} else {
			$status = '';
		}
		$per_page    = 24;
		$total_pages = (int) ceil( $db->count_videos( $args ) / $per_page );
		$videos      = $db->list_videos(
			$args + array(
				'limit'  => $per_page,
				'offset' => ( $page_num - 1 ) * $per_page,
			)
		);
		include AIPVG_FREE_DIR . 'includes/admin/views/view-library.php';
	}

	public function render_upgrade() {
		$this->require_capability();
		include AIPVG_FREE_DIR . 'includes/admin/views/view-upgrade.php';
	}

	public function render_settings() {
		$this->require_capability();
		$general   = (array) get_option( 'aipvg_free_general', array() );
		$watermark = (array) get_option( 'aipvg_free_watermark', array() );
		$providers = (array) get_option( 'aipvg_free_providers', array() );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab navigation, no action.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		include AIPVG_FREE_DIR . 'includes/admin/views/view-settings.php';
	}

	// ---------- AJAX ----------

	public function ajax_generate_video() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
		$result = Plugin::instance()->video_generator->create_job(
			array(
				'product_id' => isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0,
				'prompt'     => isset( $_POST['prompt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['prompt'] ) ) : '',
				'provider'   => isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '',
			)
		);
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'video_id' => (int) $result ) );
	}

	public function ajax_delete_video() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		Plugin::instance()->video_generator->remove( $id );
		wp_send_json_success();
	}

	public function ajax_retry_video() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
		$result = Plugin::instance()->video_generator->retry( isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0 );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'video_id' => (int) $result ) );
	}

	public function ajax_clear_failed() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
		wp_send_json_success( array( 'deleted' => Plugin::instance()->db->delete_failed() ) );
	}

	public function ajax_search_products() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
		$term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
		$out  = array();

		// Primary path — wc_get_products. On some WC + alt-DB stacks (e.g. SQLite) this
		// returns nothing, so we fall back to a direct WP_Query of the product CPT.
		$args = array(
			'limit'  => 20,
			'status' => array( 'publish', 'private' ),
			'return' => 'ids',
		);
		if ( $term ) {
			$args['s'] = $term;
		}
		$ids = function_exists( 'wc_get_products' ) ? wc_get_products( $args ) : array();

		if ( empty( $ids ) ) {
			$query_args = array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			);
			if ( $term ) {
				$query_args['s'] = $term;
			}
			$ids = get_posts( $query_args );
		}

		// Product titles come back HTML-encoded ("Footrest &amp; Cup Holder"). The JS inserts
		// them with .text(), which escapes again, so the entity would be shown literally.
		foreach ( (array) $ids as $id ) {
			$p     = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $id ) : null;
			$title = $p ? $p->get_name() : get_the_title( (int) $id );
			if ( ! $title ) {
				continue;
			}
			$out[] = array(
				'id'   => (int) ( $p ? $p->get_id() : $id ),
				'name' => wp_specialchars_decode( $title, ENT_QUOTES ) . ' (#' . (int) ( $p ? $p->get_id() : $id ) . ')',
			);
		}
		wp_send_json_success( $out );
	}
}
