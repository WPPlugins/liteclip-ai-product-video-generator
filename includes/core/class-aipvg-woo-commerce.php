<?php
/**
 * WooCommerce integration: meta storage and product page video rendering.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class WooCommerce {

	const META_VIDEO_URL     = '_ai_product_video_url';
	const META_VIDEO_ATT_ID  = '_ai_product_video_attachment_id';
	const META_VIDEO_THUMB   = '_ai_product_video_thumbnail';
	const META_VIDEO_UPDATED = '_ai_product_video_updated_at';
	const META_THEME_VIDEO   = '_ai_product_video_theme_attachment';
	const META_THEME_GALLERY = '_product_video_gallery';

	/** The theme the videos were last copied for, or how far a copy in progress got. */
	const OPTION_THEME_SYNC = 'aipvg_free_theme_sync';
	/** How far a cache clean-up in progress got. Exists only while one runs. */
	const OPTION_PURGE = 'aipvg_free_purge_offset';
	/** Products handled in one go by the background jobs. */
	const SWEEP_BATCH = 25;

	/** @var bool Whether the video was already printed on this page. */
	private $rendered = false;

	/** @var bool Whether a settings save already started the cache clean-up in this request. */
	private $purge_started = false;

	/** @var \WC_Product|null The product whose video this page printed first. */
	private $shown_product = null;

	public function register_hooks() {
		$placement = self::display_settings()['placement'];
		add_action( 'init', array( $this, 'sync_theme_videos' ), 30 );
		add_action( Queue::HOOK_SWEEP, array( $this, 'run_sweep' ) );
		if ( 'auto' === $placement && self::theme_section() ) {
			// The theme shows the video in its own Product Video section. The plugin's own player
			// still covers a product whose video is not in that section.
			add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'render_product_video' ), 5 );
			add_action( 'woocommerce_after_single_product_summary', array( $this, 'render_product_video' ), 5 );
		} elseif ( 'auto' === $placement ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_product_video' ), 8 );
			// Page-builder product templates (Elementor, XStore …) often skip the summary hook but
			// still print the add-to-cart form, so the video falls back to the form's hooks.
			add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'render_product_video' ), 5 );
			add_action( 'woocommerce_after_single_product_summary', array( $this, 'render_product_video' ), 5 );
			add_action( 'wp_footer', array( $this, 'render_late_video' ), 5 );
		} elseif ( 'below' === $placement ) {
			add_action( 'woocommerce_after_single_product_summary', array( $this, 'render_product_video' ), 5 );
			add_action( 'wp_footer', array( $this, 'render_late_video' ), 5 );
		} elseif ( 'tab' === $placement ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'add_video_tab' ) );
		}
		add_action( 'wp_footer', array( $this, 'print_schema' ) );
		// These settings change the markup of every page that shows a video.
		foreach ( array( 'update_option_aipvg_free_display', 'add_option_aipvg_free_display', 'update_option_aipvg_free_watermark', 'add_option_aipvg_free_watermark' ) as $hook ) {
			add_action( $hook, array( $this, 'purge_video_pages' ) );
		}
		add_shortcode( 'aipvg_product_video', array( $this, 'shortcode' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
	}

	public function attach_video_to_product( $product_id, $video_url, $attachment_id, $thumbnail_url = '' ) {
		$product_id = (int) $product_id;
		if ( ! $product_id ) {
			return;
		}
		update_post_meta( $product_id, self::META_VIDEO_URL, esc_url_raw( $video_url ) );
		update_post_meta( $product_id, self::META_VIDEO_ATT_ID, (int) $attachment_id );
		if ( $thumbnail_url ) {
			update_post_meta( $product_id, self::META_VIDEO_THUMB, esc_url_raw( $thumbnail_url ) );
		}
		update_post_meta( $product_id, self::META_VIDEO_UPDATED, current_time( 'mysql', true ) );

		$this->set_theme_video( $product_id, (int) $attachment_id );
		$this->purge_page_cache( $product_id );
	}

	/**
	 * The meta field of the active theme's own Product Video section, when it has one. The owner's
	 * own videos stay in that section; only the plugin's entry changes.
	 *
	 * @return string Meta key, or ''.
	 */
	public static function theme_section() {
		$key = 'xstore' === get_template() ? self::META_THEME_GALLERY : '';
		/**
		 * The meta key holding a comma-separated list of video attachments in the theme's own
		 * product video section. Return '' to always use the plugin's player.
		 *
		 * @param string $key Meta key.
		 */
		return (string) apply_filters( 'aipvg_free_theme_video_meta', $key );
	}

	/**
	 * Whether the theme's own section is showing this product's video.
	 *
	 * @param int $product_id Product.
	 * @return bool
	 */
	public function in_theme_section( $product_id ) {
		if ( 'auto' !== self::display_settings()['placement'] || '' === self::theme_section() ) {
			return false;
		}
		$ours = (int) get_post_meta( $product_id, self::META_THEME_VIDEO, true );
		return $ours > 0 && $ours === (int) get_post_meta( $product_id, self::META_VIDEO_ATT_ID, true );
	}

	/**
	 * Copy existing videos into the theme's section: after an update from a version without this,
	 * and after switching to a theme that has one. Once per theme.
	 *
	 * This runs on every request, so it only compares one saved value and, the first time, asks
	 * for the work to be done in the background. No product is touched here.
	 */
	public function sync_theme_videos() {
		$key = self::theme_section();
		if ( '' === $key ) {
			return;
		}
		$target = get_template() . ':' . $key;
		$state  = get_option( self::OPTION_THEME_SYNC );
		if ( $state === $target ) {
			return; // Done for this theme.
		}
		if ( ! is_array( $state ) || ( $state['target'] ?? '' ) !== $target ) {
			// Saved before any product is touched, so a later request never starts the same work again.
			update_option(
				self::OPTION_THEME_SYNC,
				array(
					'target' => $target,
					'offset' => 0,
				),
				true
			);
		}
		\AIPVG\Free\Plugin::instance()->queue->enqueue_sweep( 'theme_sync' );
	}

	/**
	 * One background batch of a job that walks through the products with a video.
	 *
	 * @param string $job 'theme_sync' or 'purge'.
	 */
	public function run_sweep( $job ) {
		if ( 'theme_sync' === $job ) {
			$more = $this->theme_sync_batch();
		} elseif ( 'purge' === $job ) {
			$more = $this->purge_batch();
		} else {
			return;
		}
		if ( $more ) {
			\AIPVG\Free\Plugin::instance()->queue->enqueue_sweep( (string) $job, true );
		}
	}

	/**
	 * Products that have a video, a few at a time and always in the same order.
	 *
	 * @param string $meta_key Meta key that marks them.
	 * @param string $status   Post status.
	 * @param int    $offset   How many were handled already.
	 * @return int[]
	 */
	private function products_with_video( $meta_key, $status, $offset ) {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => $status,
					'posts_per_page' => self::SWEEP_BATCH,
					'offset'         => max( 0, (int) $offset ),
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				)
			)
		);
	}

	/**
	 * Copy the next few videos into the theme's section, and save how far the work got.
	 *
	 * @return bool True when products are left for another batch.
	 */
	public function theme_sync_batch() {
		$key   = self::theme_section();
		$state = get_option( self::OPTION_THEME_SYNC );
		if ( '' === $key || ! is_array( $state ) ) {
			return false;
		}
		$target = get_template() . ':' . $key;
		if ( ( $state['target'] ?? '' ) !== $target ) {
			// The theme changed in the meantime. The next request starts over for the new one.
			delete_option( self::OPTION_THEME_SYNC );
			return false;
		}
		$offset = max( 0, (int) ( $state['offset'] ?? 0 ) );
		$ids    = $this->products_with_video( self::META_VIDEO_ATT_ID, 'any', $offset );
		foreach ( $ids as $product_id ) {
			$attachment_id = (int) get_post_meta( $product_id, self::META_VIDEO_ATT_ID, true );
			if ( $attachment_id && $attachment_id !== (int) get_post_meta( $product_id, self::META_THEME_VIDEO, true ) ) {
				$this->set_theme_video( $product_id, $attachment_id );
				$this->purge_page_cache( $product_id );
			}
		}
		if ( count( $ids ) < self::SWEEP_BATCH ) {
			update_option( self::OPTION_THEME_SYNC, $target, true );
			return false;
		}
		update_option(
			self::OPTION_THEME_SYNC,
			array(
				'target' => $target,
				'offset' => $offset + count( $ids ),
			),
			true
		);
		return true;
	}

	/**
	 * Put a video in the theme's section, in place of the one the plugin added before.
	 *
	 * @param int $product_id    Product.
	 * @param int $attachment_id Video, or 0 to only take the old one out.
	 */
	private function set_theme_video( $product_id, $attachment_id ) {
		$key = self::theme_section();
		if ( '' === $key ) {
			return;
		}
		$ours = (int) get_post_meta( $product_id, self::META_THEME_VIDEO, true );
		$ids  = array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $product_id, $key, true ) ) ) );
		$ids  = array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $ours ) {
					return $id !== $ours;
				}
			)
		);
		if ( $attachment_id ) {
			array_unshift( $ids, $attachment_id );
			update_post_meta( $product_id, self::META_THEME_VIDEO, $attachment_id );
		} else {
			delete_post_meta( $product_id, self::META_THEME_VIDEO );
		}
		if ( $ids ) {
			update_post_meta( $product_id, $key, implode( ',', $ids ) );
		} else {
			delete_post_meta( $product_id, $key );
		}
	}

	/**
	 * Drop cached copies of a product page. Visitors who are not logged in would otherwise keep
	 * getting the page as it was before its video changed.
	 *
	 * @param int $product_id Product.
	 */
	private function purge_page_cache( $product_id ) {
		clean_post_cache( $product_id );
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $product_id );
		}
		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $product_id );
		}
		do_action( 'litespeed_purge_post', $product_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	}

	/**
	 * Clear the cached pages of products that show a video, after a setting that changes them.
	 * The first few are cleared straight away and the rest in the background, so saving the
	 * settings stays quick in a shop with many videos.
	 */
	public function purge_video_pages() {
		if ( $this->purge_started ) {
			return; // One settings save can change two of the options this listens to.
		}
		$this->purge_started = true;
		update_option( self::OPTION_PURGE, 0, false );
		if ( $this->purge_batch() ) {
			\AIPVG\Free\Plugin::instance()->queue->enqueue_sweep( 'purge' );
		}
	}

	/**
	 * Clear the cached pages of the next few products, and save how far the work got.
	 *
	 * @return bool True when products are left for another batch.
	 */
	public function purge_batch() {
		$offset = get_option( self::OPTION_PURGE, null );
		if ( null === $offset || false === $offset ) {
			return false;
		}
		$ids = $this->products_with_video( self::META_VIDEO_URL, 'publish', (int) $offset );
		foreach ( $ids as $id ) {
			$this->purge_page_cache( $id );
		}
		if ( count( $ids ) < self::SWEEP_BATCH ) {
			delete_option( self::OPTION_PURGE );
			return false;
		}
		update_option( self::OPTION_PURGE, (int) $offset + count( $ids ), false );
		return true;
	}

	public function get_product_video_url( $product_id ) {
		return (string) get_post_meta( (int) $product_id, self::META_VIDEO_URL, true );
	}

	/**
	 * Print the product video once per page, from whichever hook fires first.
	 */
	public function render_product_video() {
		global $product;
		if ( $this->rendered || ! is_product() ) {
			return;
		}
		if ( $product instanceof \WC_Product && $this->in_theme_section( $product->get_id() ) ) {
			return; // The theme's own section shows it.
		}
		$html = $this->get_video_html( $product );
		if ( '' === $html ) {
			return;
		}
		$this->rendered = true;
		echo wp_kses( $html, self::player_tags() );
	}

	/**
	 * Last resort for automatic placement. A page-builder template that skips the summary hook
	 * and has no add-to-cart form, because the product is out of stock, fires none of the hooks
	 * above. PHP can't reach into such a template, so the player is printed here and a script
	 * moves it: above the tabs for "below the summary", otherwise below the price. Without
	 * anything to anchor to, nothing is shown.
	 */
	public function render_late_video() {
		if ( $this->rendered || ! is_product() ) {
			return;
		}
		$html = $this->get_video_html( wc_get_product( get_queried_object_id() ) );
		if ( '' === $html ) {
			return;
		}
		$this->rendered = true;
		// assets/js/front.js moves the player to its place: above the tabs for "below the summary",
		// otherwise below the price.
		$this->enqueue_front_script();
		printf(
			'<template id="aipvg-late-video" data-aipvg-below="%1$s">%2$s</template>',
			'below' === self::display_settings()['placement'] ? '1' : '0',
			wp_kses( $html, self::player_tags() )
		);
	}

	/**
	 * The storefront script: places a late player and starts self-playing videos only while they
	 * are on screen. Loaded only on pages that print a player which needs it.
	 */
	private function enqueue_front_script() {
		wp_enqueue_script(
			'aipvg-free-front',
			AIPVG_FREE_URL . 'assets/js/front.js',
			array(),
			AIPVG_FREE_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	/**
	 * The tags and attributes a player is made of, for wp_kses() where it is printed.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function player_tags() {
		return array(
			'div'    => array( 'class' => true ),
			'h3'     => array( 'class' => true ),
			'video'  => array(
				'controls'                => true,
				'playsinline'             => true,
				'preload'                 => true,
				'muted'                   => true,
				'loop'                    => true,
				'data-aipvg-autoplay'     => true,
				'style'                   => true,
				'controlslist'            => true,
				'disablepictureinpicture' => true,
				'poster'                  => true,
			),
			'source' => array(
				'src'  => true,
				'type' => true,
			),
			'span'   => array(
				'class'       => true,
				'aria-hidden' => true,
				'style'       => true,
			),
		);
	}

	/**
	 * [aipvg_product_video id="123"] — for page builders that skip WooCommerce's hooks.
	 * Without an id it uses the product being viewed.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'aipvg_product_video' );
		$product = $atts['id'] ? wc_get_product( (int) $atts['id'] ) : ( $GLOBALS['product'] ?? null );
		if ( ! $product instanceof \WC_Product ) {
			$product = wc_get_product( get_the_ID() );
		}
		$html = $product ? $this->get_video_html( $product ) : '';
		if ( '' !== $html && ! $atts['id'] ) {
			$this->rendered = true; // The hooks must not print it a second time.
		}
		return wp_kses( $html, self::player_tags() );
	}

	/**
	 * Whether the person looking at this page may see the product at all. A shortcode can name any
	 * product, and the footer hooks run even where WooCommerce shows a password form instead of
	 * the product, so every way of printing a video asks this first.
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public function visible_to_viewer( \WC_Product $product ) {
		$id = $product->get_id();
		if ( 'publish' !== get_post_status( $id ) ) {
			return current_user_can( 'read_post', $id );
		}
		return ! post_password_required( $id );
	}

	/**
	 * Player markup for a product, or '' when it has no video.
	 *
	 * @param \WC_Product|mixed $product      Product.
	 * @param bool              $with_heading Print the heading from the settings.
	 * @return string
	 */
	public function get_video_html( $product, $with_heading = true ) {
		if ( ! $product instanceof \WC_Product || ! $this->visible_to_viewer( $product ) ) {
			return '';
		}
		$video_url = $this->get_product_video_url( $product->get_id() );
		if ( ! $video_url ) {
			return '';
		}
		$thumb = (string) get_post_meta( $product->get_id(), self::META_VIDEO_THUMB, true );

		// A file that already carries the mark (burned in by Pro) is not overlaid twice.
		$attachment_id = (int) get_post_meta( $product->get_id(), self::META_VIDEO_ATT_ID, true );
		$burned        = $attachment_id && get_post_meta( $attachment_id, Watermark::META_BURNED, true );
		$overlay       = $burned ? '' : \AIPVG\Free\Plugin::instance()->watermark->overlay_html();

		if ( ! wp_style_is( 'aipvg-free-front', 'enqueued' ) ) {
			wp_register_style( 'aipvg-free-front', false, array(), AIPVG_FREE_VERSION );
			wp_enqueue_style( 'aipvg-free-front' );
			wp_add_inline_style( 'aipvg-free-front', Watermark::frontend_css() );
		}

		// Native fullscreen and picture-in-picture show the bare video without the overlay,
		// so they are switched off only while an overlay is being drawn.
		$display  = self::display_settings();
		$no_share = '';
		if ( $overlay ) {
			$no_share = ( $display['controls'] ? ' controlslist="nofullscreen"' : '' ) . ' disablepictureinpicture';
		}
		// preload="none" keeps the page itself free of video bytes. Nothing downloads until the
		// visitor presses play, or the player scrolls into view when it plays by itself.
		$player = ( $display['controls'] ? 'controls ' : '' ) . 'playsinline preload="none"'
			. ( $display['autoplay'] ? ' muted data-aipvg-autoplay="1"' : '' )
			. ( $display['loop'] ? ' loop' : '' );
		// With nothing downloaded yet the browser would take its shape from the poster, and the page
		// would jump when a square video replaced a tall product photo.
		$video_meta = wp_get_attachment_metadata( (int) get_post_meta( $product->get_id(), self::META_VIDEO_ATT_ID, true ) );
		if ( ! empty( $video_meta['width'] ) && ! empty( $video_meta['height'] ) ) {
			$player .= sprintf( ' style="aspect-ratio:%d/%d;object-fit:cover"', (int) $video_meta['width'], (int) $video_meta['height'] );
		}
		if ( ! empty( $display['autoplay'] ) ) {
			$this->enqueue_front_script();
		}
		$title  = $with_heading && '' !== $display['heading']
			? '<h3 class="aipvg-product-video__title">' . esc_html( $display['heading'] ) . '</h3>'
			: '';

		$this->shown_product = $this->shown_product ?: $product;

		return sprintf(
			'<div class="aipvg-product-video">%5$s<div class="aipvg-player"><video %6$s%1$s%2$s><source src="%3$s" type="video/mp4"></video>%4$s</div></div>',
			$no_share,
			$thumb ? ' poster="' . esc_url( $thumb ) . '"' : '',
			esc_url( $video_url ),
			$overlay,
			$title,
			$player
		);
	}

	/**
	 * Saved product-page options, with defaults.
	 *
	 * @return array{placement:string,heading:string,controls:int,autoplay:int,loop:int,schema:int}
	 */
	public static function display_settings() {
		return wp_parse_args(
			(array) get_option( 'aipvg_free_display', array() ),
			array(
				'placement' => 'auto',
				'heading'   => '',
				'controls'  => 0,
				'autoplay'  => 1,
				'loop'      => 1,
				'schema'    => 1,
			)
		);
	}

	/**
	 * Add a "Video" tab for products that have one.
	 *
	 * @param array $tabs Product tabs.
	 * @return array
	 */
	public function add_video_tab( $tabs ) {
		global $product;
		if ( $product instanceof \WC_Product && $this->visible_to_viewer( $product ) && $this->get_product_video_url( $product->get_id() ) ) {
			$heading             = self::display_settings()['heading'];
			$tabs['aipvg_video'] = array(
				'title'    => '' !== $heading ? $heading : __( 'Video', 'liteclip-ai-product-video-generator' ),
				'priority' => 15,
				'callback' => array( $this, 'render_video_tab' ),
			);
		}
		return $tabs;
	}

	public function render_video_tab() {
		global $product;
		$this->rendered = true;
		echo wp_kses( $this->get_video_html( $product, false ), self::player_tags() );
	}

	/**
	 * VideoObject structured data for the video that was printed on this page. Search engines
	 * require a thumbnail, so a product without any image gets no markup.
	 */
	public function print_schema() {
		$product = $this->shown_product;
		// In the theme's section the plugin prints no player of its own.
		if ( ! $product && is_product() && self::theme_section() && 'auto' === self::display_settings()['placement'] ) {
			$candidate = wc_get_product( get_queried_object_id() );
			$product   = $candidate && $this->visible_to_viewer( $candidate ) && $this->get_product_video_url( $candidate->get_id() ) ? $candidate : null;
		}
		if ( ! $product || empty( self::display_settings()['schema'] ) ) {
			return;
		}
		$id    = $product->get_id();
		$thumb = (string) get_post_meta( $id, self::META_VIDEO_THUMB, true );
		if ( '' === $thumb && $product->get_image_id() ) {
			$thumb = (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'large' );
		}
		if ( '' === $thumb ) {
			return;
		}
		$name    = wp_strip_all_tags( $product->get_name() );
		$about   = wp_strip_all_tags( strip_shortcodes( $product->get_short_description() ?: $product->get_description() ) );
		$updated = (string) get_post_meta( $id, self::META_VIDEO_UPDATED, true );
		$schema  = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'VideoObject',
			'name'         => $name,
			'description'  => '' !== trim( $about ) ? mb_substr( trim( $about ), 0, 300 ) : $name,
			'thumbnailUrl' => $thumb,
			'uploadDate'   => gmdate( 'c', $updated ? (int) strtotime( $updated . ' UTC' ) : (int) get_post_time( 'U', true, $id ) ),
			'contentUrl'   => $this->get_product_video_url( $id ),
		);
		$latest  = \AIPVG\Free\Plugin::instance()->db->list_videos(
			array(
				'product_id' => $id,
				'status'     => 'completed',
				'limit'      => 1,
			)
		);
		if ( ! empty( $latest[0]['duration'] ) ) {
			$schema['duration'] = 'PT' . (int) $latest[0]['duration'] . 'S';
		}
		wp_print_inline_script_tag( (string) wp_json_encode( $schema ), array( 'type' => 'application/ld+json' ) );
	}

	/**
	 * Take a deleted video off its product page. An older finished video takes over if there
	 * is one. Nothing changes when a different video is the current one.
	 *
	 * @param int    $product_id Product.
	 * @param string $video_url  URL of the video being deleted.
	 */
	public function detach_video( $product_id, $video_url ) {
		if ( '' === $video_url || $this->get_product_video_url( $product_id ) !== $video_url ) {
			return;
		}
		foreach ( array( self::META_VIDEO_URL, self::META_VIDEO_ATT_ID, self::META_VIDEO_THUMB, self::META_VIDEO_UPDATED ) as $key ) {
			delete_post_meta( $product_id, $key );
		}
		$this->set_theme_video( $product_id, 0 );
		// Versions before 2.0.3 also wrote the address under these two keys. Nothing writes them
		// any more; a value that still holds this video's address is removed with the video.
		foreach ( array( '_product_video_url', '_woo_product_video_url' ) as $key ) {
			delete_post_meta( $product_id, $key, $video_url );
		}
		$older = \AIPVG\Free\Plugin::instance()->db->list_videos(
			array(
				'product_id' => $product_id,
				'status'     => 'completed',
				'limit'      => 1,
			)
		);
		if ( ! empty( $older[0]['video_url'] ) ) {
			$this->attach_video_to_product( $product_id, $older[0]['video_url'], (int) $older[0]['attachment_id'], (string) $older[0]['thumbnail_url'] );
		}
		$this->purge_page_cache( $product_id );
	}

	public function register_metabox() {
		add_meta_box(
			'aipvg_product_video',
			__( 'Product Micro Video', 'liteclip-ai-product-video-generator' ),
			array( $this, 'render_metabox' ),
			'product',
			'side',
			'default'
		);
	}

	public function render_metabox( $post ) {
		$url       = $this->get_product_video_url( $post->ID );
		$updated   = (string) get_post_meta( $post->ID, self::META_VIDEO_UPDATED, true );
		$generate  = admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-generate&product_id=' . $post->ID );
		echo '<div class="aipvg-metabox">';
		if ( $url ) {
			printf( '<video controls preload="none" style="width:100%%;border-radius:6px;" src="%s"></video>', esc_url( $url ) );
			printf( '<p style="font-size:11px;color:#777;margin:6px 0 8px;">%s %s</p>', esc_html__( 'Last updated:', 'liteclip-ai-product-video-generator' ), esc_html( $updated ) );
		} else {
			echo '<p style="margin:0 0 8px;color:#666;">' . esc_html__( 'No video yet.', 'liteclip-ai-product-video-generator' ) . '</p>';
		}
		printf(
			'<a href="%s" class="button button-primary" style="width:100%%;text-align:center;">%s</a>',
			esc_url( $generate ),
			esc_html__( 'Make video', 'liteclip-ai-product-video-generator' )
		);
		echo '</div>';
	}
}
