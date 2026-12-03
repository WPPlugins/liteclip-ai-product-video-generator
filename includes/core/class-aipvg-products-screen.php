<?php
/**
 * Video status on the WooCommerce Products screen: a column, a row action and a filter.
 *
 * @package AIPVG_Free
 *
 * phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
 */

namespace AIPVG\Free\Core;

use AIPVG\Free\Plugin;

defined( 'ABSPATH' ) || exit;

class ProductsScreen {

	const COLUMN = 'aipvg_video';
	const FILTER = 'aipvg_video';

	public function register_hooks() {
		add_filter( 'manage_edit-product_columns', array( $this, 'add_column' ) );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_action' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'render_filter' ) );
		add_action( 'pre_get_posts', array( $this, 'apply_filter' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_css' ) );
	}

	public function add_column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'name' === $key ) {
				$out[ self::COLUMN ] = __( 'Video', 'liteclip-ai-product-video-generator' );
			}
		}
		if ( ! isset( $out[ self::COLUMN ] ) ) {
			$out[ self::COLUMN ] = __( 'Video', 'liteclip-ai-product-video-generator' );
		}
		return $out;
	}

	public function render_column( $column, $post_id ) {
		if ( self::COLUMN !== $column ) {
			return;
		}
		$plugin = Plugin::instance();
		$latest = $plugin->db->latest_for_product( (int) $post_id );
		$status = (string) ( $latest['status'] ?? '' );
		$url    = $plugin->woocommerce->get_product_video_url( (int) $post_id );

		if ( in_array( $status, array( 'pending', 'processing', 'scheduled' ), true ) ) {
			$this->badge( 'working', __( 'In progress', 'liteclip-ai-product-video-generator' ) );
		} elseif ( $url ) {
			printf( '<a href="%1$s" target="_blank" rel="noopener">', esc_url( $url ) );
			$this->badge( 'ready', __( 'Ready', 'liteclip-ai-product-video-generator' ) );
			echo '</a>';
		} elseif ( 'failed' === $status ) {
			$this->badge( 'failed', __( 'Failed', 'liteclip-ai-product-video-generator' ) );
		} else {
			$this->badge( 'none', __( 'No video', 'liteclip-ai-product-video-generator' ) );
		}
	}

	private function badge( $kind, $label ) {
		printf( '<span class="aipvg-col aipvg-col--%1$s">%2$s</span>', esc_attr( $kind ), esc_html( $label ) );
	}

	public function row_action( $actions, $post ) {
		if ( 'product' !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'manage_woocommerce' ) ) {
			return $actions;
		}
		$actions['aipvg_generate'] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-generate&product_id=' . (int) $post->ID ) ),
			esc_html__( 'Make video', 'liteclip-ai-product-video-generator' )
		);
		return $actions;
	}

	public function render_filter( $post_type ) {
		if ( 'product' !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		$current = isset( $_GET[ self::FILTER ] ) ? sanitize_key( wp_unslash( $_GET[ self::FILTER ] ) ) : '';
		printf( '<select name="%s">', esc_attr( self::FILTER ) );
		printf( '<option value="">%s</option>', esc_html__( 'Any video status', 'liteclip-ai-product-video-generator' ) );
		printf( '<option value="with" %1$s>%2$s</option>', selected( $current, 'with', false ), esc_html__( 'Has a video', 'liteclip-ai-product-video-generator' ) );
		printf( '<option value="without" %1$s>%2$s</option>', selected( $current, 'without', false ), esc_html__( 'No video', 'liteclip-ai-product-video-generator' ) );
		echo '</select>';
	}

	public function apply_filter( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		$filter = isset( $_GET[ self::FILTER ] ) ? sanitize_key( wp_unslash( $_GET[ self::FILTER ] ) ) : '';
		if ( 'with' === $filter ) {
			$clause = array(
				'key'     => WooCommerce::META_VIDEO_URL,
				'value'   => '',
				'compare' => '!=',
			);
		} elseif ( 'without' === $filter ) {
			$clause = array(
				'relation' => 'OR',
				array(
					'key'     => WooCommerce::META_VIDEO_URL,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => WooCommerce::META_VIDEO_URL,
					'value' => '',
				),
			);
		} else {
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = $clause;
		$query->set( 'meta_query', $meta );
	}

	/**
	 * The plugin's stylesheet is not loaded on this core screen, so the badges carry their own.
	 */
	public function enqueue_css() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-product' !== $screen->id ) {
			return;
		}
		$handle = 'aipvg-products-screen';
		wp_register_style( $handle, false, array(), AIPVG_FREE_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style(
			$handle,
			'.column-' . self::COLUMN . '{width:96px}'
			. '.aipvg-col{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:600;line-height:18px;white-space:nowrap}'
			. '.aipvg-col--ready{background:#e3f7ec;color:#07694a}'
			. '.aipvg-col--working{background:#fff4c2;color:#6d5200}'
			. '.aipvg-col--failed{background:#fdeceb;color:#a01b1b}'
			. '.aipvg-col--none{background:#f0f0f1;color:#50575e}'
		);
	}
}
