<?php
/**
 * Micro videos: the server side of making a light video from a product's own images.
 *
 * Most hosts have no ffmpeg, so the video is drawn and encoded in the shop owner's browser
 * (assets/js/micro-video.js) and only the finished file comes back here, costing no AI credits.
 * The same route makes videos from AI services lighter.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

use AIPVG\Free\Plugin;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- every AJAX handler calls guard() first, which checks the nonce.

class MicroVideo {

	const PROVIDER           = 'template';
	const META_LIGHT_PENDING = '_aipvg_light_pending';
	const CAPABILITY         = 'manage_woocommerce';
	const MAX_UPLOAD         = 20 * MB_IN_BYTES;
	const MAX_IMAGES         = 6;
	const IMAGE_SIDE         = 800;
	const MAX_IMAGE_BYTES    = 4 * MB_IN_BYTES;
	/** Length of a template video, in seconds. */
	const DURATION           = AIPVG_FREE_DURATION;
	const QUALITIES          = array(
		'ultra'    => array( 'long' => 480, 'fps' => 12, 'kbps' => 260 ),
		'light'    => array( 'long' => 640, 'fps' => 15, 'kbps' => 450 ),
	);
	const SHAPES             = array( 'square', 'portrait', 'landscape', 'vertical' );

	public function register_hooks() {
		foreach ( array( 'product', 'save', 'pending', 'light_save' ) as $name ) {
			add_action( 'wp_ajax_aipvg_micro_' . $name, array( $this, 'ajax_' . $name ) );
		}
	}

	/**
	 * Saved choices, with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$general = wp_parse_args(
			(array) get_option( 'aipvg_free_general', array() ),
			array(
				'default_mode'     => 'template',
				'default_template' => Templates::DEFAULT_ID,
				'micro_quality'    => 'light',
				'micro_shape'      => 'square',
				'micro_name'       => 1,
				'micro_price'      => 1,
				'micro_badge'      => 1,
				'micro_outro'      => 1,
				'light_ai'         => 1,
			)
		);
		$general['micro_duration'] = self::DURATION;
		return $general;
	}

	/**
	 * Clean the micro-video fields of a settings save.
	 *
	 * @param array $input Submitted values.
	 * @return array
	 */
	public static function sanitize_settings( array $input ) {
		// Only the form says what a missing checkbox means. In any other save a value that is given
		// is checked like the form's, and one that is missing stays as it is saved.
		if ( empty( $input['micro_form'] ) ) {
			$fields = array_flip( array( 'default_mode', 'default_template', 'micro_quality', 'micro_shape', 'micro_name', 'micro_price', 'micro_badge', 'micro_outro', 'light_ai' ) );
			$input  = array_intersect_key( $input, $fields ) + array_intersect_key( self::settings(), $fields );
		}
		$template = (string) ( $input['default_template'] ?? Templates::DEFAULT_ID );
		$quality  = (string) ( $input['micro_quality'] ?? 'light' );
		$shape    = (string) ( $input['micro_shape'] ?? 'square' );
		return array(
			'default_mode'     => 'ai' === ( $input['default_mode'] ?? '' ) ? 'ai' : 'template',
			'default_template' => Templates::get( $template ) ? $template : Templates::DEFAULT_ID,
			'micro_quality'    => isset( self::QUALITIES[ $quality ] ) ? $quality : 'light',
			'micro_shape'      => in_array( $shape, self::SHAPES, true ) ? $shape : 'square',
			'micro_name'       => empty( $input['micro_name'] ) ? 0 : 1,
			'micro_price'      => empty( $input['micro_price'] ) ? 0 : 1,
			'micro_badge'      => empty( $input['micro_badge'] ) ? 0 : 1,
			'micro_outro'      => empty( $input['micro_outro'] ) ? 0 : 1,
			'light_ai'         => empty( $input['light_ai'] ) ? 0 : 1,
		);
	}

	/**
	 * What the browser needs on every plugin screen.
	 *
	 * @return array
	 */
	public function client_config() {
		$s = self::settings();
		return array(
			'templates'  => array_values( Templates::all() ),
			'categories' => Templates::categories(),
			'defaults'   => array(
				'mode'     => $s['default_mode'],
				'template' => $s['default_template'],
				'duration' => (int) $s['micro_duration'],
				'quality'  => $s['micro_quality'],
				'shape'    => $s['micro_shape'],
				'name'     => (bool) $s['micro_name'],
				'price'    => (bool) $s['micro_price'],
				'badge'    => (bool) $s['micro_badge'],
				'outro'    => (bool) $s['micro_outro'],
			),
			'sample'     => array(
				'name'   => __( 'Your product name', 'liteclip-ai-product-video-generator' ),
				'price'  => html_entity_decode( wp_strip_all_tags( wc_price( 49 ) ), ENT_QUOTES, 'UTF-8' ),
				'cta'    => __( 'Shop now', 'liteclip-ai-product-video-generator' ),
			),
			'i18n'       => array(
				'unsupported'   => __( 'This browser cannot make videos. Open this page in the current Chrome, Edge or Safari, over https.', 'liteclip-ai-product-video-generator' ),
				'pick_product'  => __( 'Pick a product first.', 'liteclip-ai-product-video-generator' ),
				'loading'       => __( 'Reading the product images…', 'liteclip-ai-product-video-generator' ),
				/* translators: %d: percent done */
				'rendering'     => __( 'Making the video… %d%%', 'liteclip-ai-product-video-generator' ),
				'uploading'     => __( 'Saving it to the product…', 'liteclip-ai-product-video-generator' ),
				/* translators: %s: file size, such as 340 KB */
				'done'          => __( 'Done. The video is on the product page and weighs %s.', 'liteclip-ai-product-video-generator' ),
				'view_product'  => __( 'View product', 'liteclip-ai-product-video-generator' ),
				'failed'        => __( 'The video could not be made.', 'liteclip-ai-product-video-generator' ),
				'leave'         => __( 'Videos are still being made in this tab.', 'liteclip-ai-product-video-generator' ),
				'all_cat'       => __( 'All', 'liteclip-ai-product-video-generator' ),
				/* translators: %d: number of products */
				'waiting'       => __( 'Making %d AI videos lighter. Do not close this tab or leave this page until this message says they are finished.', 'liteclip-ai-product-video-generator' ),
				'waiting_done'  => __( 'The videos are lighter now.', 'liteclip-ai-product-video-generator' ),
				'refresh'       => __( 'Refresh', 'liteclip-ai-product-video-generator' ),
				'confirm_light' => __( 'Replace this video with a lighter copy? The original file is deleted, and any AI service will not give it back.', 'liteclip-ai-product-video-generator' ),
				'lightening'    => __( 'Making it lighter… keep this tab open.', 'liteclip-ai-product-video-generator' ),
				/* translators: 1: size before, 2: size after */
				'lightened'     => __( 'Lighter: %1$s → %2$s.', 'liteclip-ai-product-video-generator' ),
				/* translators: %s: estimated file size */
				'estimate'      => __( 'About %s', 'liteclip-ai-product-video-generator' ),
			),
		);
	}

	private function guard() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
	}

	public function ajax_product() {
		$this->guard();
		$product = wc_get_product( isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0 );
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'liteclip-ai-product-video-generator' ) ) );
		}
		$data = $this->product_data( $product );
		if ( ! $data['images'] ) {
			wp_send_json_error( array( 'message' => __( 'This product has no images.', 'liteclip-ai-product-video-generator' ) ) );
		}
		wp_send_json_success( $data );
	}

	/**
	 * Everything a template draws. The images travel as data, because a canvas that has drawn an
	 * image from a CDN or another host can't be encoded.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	public function product_data( \WC_Product $product ) {
		$plugin = Plugin::instance();
		$images = array();
		foreach ( array_slice( $this->image_ids( $product ), 0, self::MAX_IMAGES ) as $image_id ) {
			$source = $this->image_source( (int) $image_id );
			if ( '' !== $source ) {
				$images[] = $source;
			}
		}
		$price   = (float) $product->get_price();
		$regular = (float) $product->get_regular_price();
		$from    = false;
		if ( $product instanceof \WC_Product_Variable ) {
			// The cheapest option, said as "From …" when the options cost different amounts.
			$price   = (float) $product->get_variation_price( 'min', true );
			$regular = (float) $product->get_variation_regular_price( 'min', true );
			$from    = $price < (float) $product->get_variation_price( 'max', true );
		}
		$on_sale = $product->is_on_sale() && $regular > $price;
		$label   = '' === (string) $product->get_price() ? '' : $this->money( $price );
		if ( $from && '' !== $label ) {
			/* translators: %s: lowest price */
			$label = sprintf( __( 'From %s', 'liteclip-ai-product-video-generator' ), $label );
		}
		return array(
			'id'        => $product->get_id(),
			'name'      => wp_specialchars_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES ),
			'price'     => $label,
			'regular'   => $on_sale ? $this->money( $regular ) : '',
			'on_sale'   => $on_sale,
			'sale_pct'  => $on_sale ? (int) round( ( $regular - $price ) / $regular * 100 ) : 0,
			'cta'       => __( 'Shop now', 'liteclip-ai-product-video-generator' ),
			'images'    => $images,
		);
	}

	/**
	 * The product's images, then any its variations add.
	 *
	 * @param \WC_Product $product Product.
	 * @return int[]
	 */
	private function image_ids( \WC_Product $product ) {
		$ids = Plugin::instance()->video_generator->collect_product_image_ids( $product );
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$image = (int) get_post_thumbnail_id( $child_id );
				if ( $image && ! in_array( $image, $ids, true ) ) {
					$ids[] = $image;
				}
			}
		}
		return $ids;
	}

	private function money( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * An image as a data URL: the smallest stored size that is still sharp at video size.
	 *
	 * @param int $image_id Attachment.
	 * @return string
	 */
	private function image_source( $image_id ) {
		$file = (string) get_attached_file( $image_id );
		if ( '' === $file ) {
			return '';
		}
		$meta = wp_get_attachment_metadata( $image_id );
		$best = $file;
		$side = PHP_INT_MAX;
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
			$long = max( (int) ( $size['width'] ?? 0 ), (int) ( $size['height'] ?? 0 ) );
			$path = path_join( dirname( $file ), (string) ( $size['file'] ?? '' ) );
			if ( $long >= self::IMAGE_SIDE && $long < $side && is_readable( $path ) ) {
				$best = $path;
				$side = $long;
			}
		}
		$mime = (string) ( wp_check_filetype( $best )['type'] ?? '' );
		if ( 0 !== strpos( $mime, 'image/' ) ) {
			return '';
		}
		if ( is_readable( $best ) && filesize( $best ) <= self::MAX_IMAGE_BYTES ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local upload.
			$bytes = file_get_contents( $best );
		} else {
			// Offloaded media has no local file.
			$url      = (string) wp_get_attachment_image_url( $image_id, 'large' );
			$response = '' !== $url ? wp_safe_remote_get( $url, array( 'timeout' => 20 ) ) : null;
			if ( ! $response || is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return '';
			}
			$bytes = wp_remote_retrieve_body( $response );
			if ( strlen( $bytes ) > self::MAX_IMAGE_BYTES ) {
				return '';
			}
			$mime = (string) ( wp_check_filetype( (string) wp_parse_url( $url, PHP_URL_PATH ) )['type'] ?? $mime );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- image bytes for a canvas.
		return is_string( $bytes ) && '' !== $bytes ? 'data:' . $mime . ';base64,' . base64_encode( $bytes ) : '';
	}

	/**
	 * Check an uploaded file really is an MP4 before it reaches the Media Library.
	 *
	 * @param array $file Entry from $_FILES.
	 * @return true|\WP_Error
	 */
	private function check_upload( array $file ) {
		$tmp  = (string) ( $file['tmp_name'] ?? '' );
		$size = (int) ( $file['size'] ?? 0 );
		if ( ! empty( $file['error'] ) || '' === $tmp || ! is_readable( $tmp ) || $size <= 0 ) {
			return new \WP_Error( 'aipvg_micro_upload', __( 'The video did not reach the server. Your host may limit upload sizes.', 'liteclip-ai-product-video-generator' ) );
		}
		if ( $size > self::MAX_UPLOAD ) {
			return new \WP_Error( 'aipvg_micro_size', __( 'That file is too large to be a micro video.', 'liteclip-ai-product-video-generator' ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the first bytes of the upload.
		$head = (string) file_get_contents( $tmp, false, null, 0, 12 );
		if ( 'ftyp' !== substr( $head, 4, 4 ) ) {
			return new \WP_Error( 'aipvg_micro_type', __( 'That file is not an MP4 video.', 'liteclip-ai-product-video-generator' ) );
		}
		return true;
	}

	/**
	 * Move a checked MP4 into the uploads folder and add it to the Media Library.
	 *
	 * Only reached from this class's admin-ajax.php actions, where WordPress has already loaded
	 * its upload, image and media functions.
	 *
	 * @param array  $file       Entry from $_FILES, already through check_upload().
	 * @param int    $product_id Product the video belongs to.
	 * @param string $label      End of the file name.
	 * @return int|\WP_Error Attachment ID.
	 */
	private function add_to_library( array $file, $product_id, $label ) {
		$slug         = sanitize_title( (string) get_the_title( $product_id ) );
		$file['name'] = ( '' !== $slug ? $slug : 'product' ) . '-' . $label . '.mp4';
		$overrides    = array(
			'test_form' => false,
			'mimes'     => array( 'mp4|m4v' => 'video/mp4' ),
		);
		// A file the browser sent goes through wp_handle_upload(). One that is already on the
		// server (WP-CLI, the plugin's own tests) goes through wp_handle_sideload().
		$tmp   = (string) ( $file['tmp_name'] ?? '' );
		$moved = is_uploaded_file( $tmp ) ? wp_handle_upload( $file, $overrides ) : wp_handle_sideload( $file, $overrides );
		if ( ! empty( $moved['error'] ) || empty( $moved['file'] ) ) {
			return new \WP_Error( 'aipvg_micro_upload', ! empty( $moved['error'] ) ? (string) $moved['error'] : __( 'The video could not be saved to the uploads folder.', 'liteclip-ai-product-video-generator' ) );
		}
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => (string) $moved['type'],
				'guid'           => (string) $moved['url'],
				'post_parent'    => (int) $product_id,
				'post_title'     => sanitize_text_field( pathinfo( (string) $moved['file'], PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			(string) $moved['file'],
			(int) $product_id,
			true
		);
		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( (string) $moved['file'] );
			return $attachment_id;
		}
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, (string) $moved['file'] ) );
		return (int) $attachment_id;
	}

	/**
	 * Save a finished template video and put it on the product.
	 *
	 * @param array $file Entry from $_FILES.
	 * @param array $args product_id, template.
	 * @return array|\WP_Error
	 */
	public function store( array $file, array $args ) {
		$plugin  = Plugin::instance();
		$product = wc_get_product( (int) ( $args['product_id'] ?? 0 ) );
		if ( ! $product ) {
			return new \WP_Error( 'aipvg_invalid_product', __( 'Product not found.', 'liteclip-ai-product-video-generator' ) );
		}
		$template = Templates::get( (string) ( $args['template'] ?? '' ) );
		if ( ! $template ) {
			return new \WP_Error( 'aipvg_micro_template', __( 'That template does not exist.', 'liteclip-ai-product-video-generator' ) );
		}
		$checked = $this->check_upload( $file );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		$product_id    = $product->get_id();
		$attachment_id = $this->add_to_library( $file, $product_id, 'micro-video' );
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		// A template video can be made again for free, so an older one only takes up space.
		foreach ( $plugin->db->list_videos( array( 'product_id' => $product_id, 'limit' => 50, 'status' => 'completed' ) ) as $old ) {
			if ( self::PROVIDER === $old['provider'] ) {
				$plugin->video_generator->remove( (int) $old['id'] );
			}
		}

		$image_ids = $plugin->video_generator->collect_product_image_ids( $product );
		$url       = (string) wp_get_attachment_url( $attachment_id );
		$thumb     = (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'woocommerce_single' );
		$row       = array(
			'product_id'        => $product_id,
			'provider'          => self::PROVIDER,
			'status'            => 'completed',
			'job_reference'     => $template['id'],
			'source_image_ids'  => (string) wp_json_encode( $image_ids ),
			'prompt'            => $template['name'],
			'duration'          => self::DURATION,
			'video_url'         => $url,
			'attachment_id'     => (int) $attachment_id,
			'thumbnail_url'     => $thumb,
			'error_message'     => '',
		);
		$video_id = $plugin->db->insert_video( $row );
		if ( ! $video_id ) {
			// Without its row the video could never be seen or deleted in the Video Library.
			wp_delete_attachment( (int) $attachment_id, true );
			return new \WP_Error( 'aipvg_db_failure', __( 'The video could not be saved to the Video Library. Deactivate and activate the plugin once to repair its database table, then try again.', 'liteclip-ai-product-video-generator' ) );
		}
		$plugin->woocommerce->attach_video_to_product( $product_id, $url, (int) $attachment_id, $thumb );
		$plugin->logger->info( 'video.complete', 'Template video made', array( 'id' => $video_id ) );
		do_action( 'aipvg_free_video_completed', $video_id );

		return array(
			'video_id'    => $video_id,
			'url'         => $url,
			'bytes'       => self::file_size( (int) $attachment_id ),
			'size'        => size_format( self::file_size( (int) $attachment_id ), 0 ),
			'product_url' => (string) get_permalink( $product_id ),
			'name'        => $product->get_name(),
		);
	}

	/**
	 * The uploaded video of this request, or an empty array. Only a file PHP itself received as an
	 * HTTP upload is accepted.
	 *
	 * @return array
	 */
	private function uploaded_video() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- a $_FILES entry; its content is checked in check_upload().
		$file = isset( $_FILES['video'] ) && is_array( $_FILES['video'] ) ? $_FILES['video'] : array();
		if ( empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return array();
		}
		return $file;
	}

	public function ajax_save() {
		$this->guard();
		$file   = $this->uploaded_video();
		$result = $this->store(
			$file,
			array(
				'product_id' => isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0,
				'template'   => isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '',
			)
		);
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( $result );
	}

	/**
	 * Replace a video's file with a lighter copy.
	 *
	 * @param int   $video_id Video.
	 * @param array $file     Entry from $_FILES.
	 * @return array|\WP_Error
	 */
	public function replace_with_lighter( $video_id, array $file ) {
		$plugin = Plugin::instance();
		$video  = $plugin->db->get_video( (int) $video_id );
		if ( ! $video || 'completed' !== $video['status'] || empty( $video['attachment_id'] ) ) {
			return new \WP_Error( 'aipvg_micro_video', __( 'That video is not in the Media Library.', 'liteclip-ai-product-video-generator' ) );
		}
		$checked = $this->check_upload( $file );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		$old_id   = (int) $video['attachment_id'];
		$old_size = self::file_size( $old_id );
		if ( (int) $file['size'] >= $old_size ) {
			delete_post_meta( $old_id, self::META_LIGHT_PENDING );
			return array(
				'video_id' => (int) $video_id,
				'replaced' => false,
				'before'   => size_format( $old_size, 0 ),
				'after'    => size_format( $old_size, 0 ),
				'bytes'    => $old_size,
				'url'      => (string) $video['video_url'],
			);
		}
		$new_id = $this->add_to_library( $file, (int) $video['product_id'], 'micro-video' );
		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}
		$url     = (string) wp_get_attachment_url( $new_id );
		$current = $plugin->woocommerce->get_product_video_url( (int) $video['product_id'] ) === (string) $video['video_url'];
		$plugin->db->update_video( (int) $video_id, array( 'video_url' => $url, 'attachment_id' => (int) $new_id ) );
		if ( $current ) {
			$plugin->woocommerce->detach_video( (int) $video['product_id'], (string) $video['video_url'] );
			$plugin->woocommerce->attach_video_to_product( (int) $video['product_id'], $url, (int) $new_id, (string) $video['thumbnail_url'] );
		}
		wp_delete_attachment( $old_id, true );
		return array(
			'video_id' => (int) $video_id,
			'replaced' => true,
			'before'   => size_format( $old_size, 0 ),
			'after'    => size_format( self::file_size( (int) $new_id ), 0 ),
			'bytes'    => self::file_size( (int) $new_id ),
			'url'      => $url,
		);
	}

	public function ajax_light_save() {
		$this->guard();
		$file   = $this->uploaded_video();
		$result = $this->replace_with_lighter( isset( $_POST['video_id'] ) ? absint( wp_unslash( $_POST['video_id'] ) ) : 0, $file );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( $result );
	}

	/**
	 * Work only a browser can do: making videos from AI services lighter.
	 */
	public function ajax_pending() {
		$this->guard();
		$plugin = Plugin::instance();
		$light  = array();
		foreach ( $plugin->db->list_videos( array( 'status' => 'completed', 'limit' => 25 ) ) as $row ) {
			if ( ! empty( $row['attachment_id'] ) && get_post_meta( (int) $row['attachment_id'], self::META_LIGHT_PENDING, true ) ) {
				$light[] = array(
					'video_id' => (int) $row['id'],
					'url'      => (string) $row['video_url'],
				);
			}
		}
		wp_send_json_success(
			array(
				'light'   => $light,
				'quality' => self::settings()['micro_quality'],
			)
		);
	}

	/**
	 * File size of a video.
	 *
	 * @param int $attachment_id Attachment.
	 * @return int Bytes.
	 */
	public static function file_size( $attachment_id ) {
		$file = (string) get_attached_file( (int) $attachment_id );
		if ( '' !== $file && is_readable( $file ) ) {
			return (int) filesize( $file );
		}
		$meta = wp_get_attachment_metadata( (int) $attachment_id );
		return (int) ( $meta['filesize'] ?? 0 );
	}

	/**
	 * Whether a video is heavier than a micro video of its length should be.
	 *
	 * @param array $video Video row.
	 * @return bool
	 */
	public static function is_heavy( array $video ) {
		if ( empty( $video['attachment_id'] ) || 'completed' !== $video['status'] ) {
			return false;
		}
		$q        = self::QUALITIES[ self::settings()['micro_quality'] ] ?? self::QUALITIES['light'];
		$duration = max( 1, (int) $video['duration'] );
		return self::file_size( (int) $video['attachment_id'] ) > $q['kbps'] * 125 * $duration * 1.6;
	}

	/**
	 * Count and total weight of the finished videos.
	 *
	 * @return array{count:int,bytes:int}
	 */
	public function storage() {
		$count = 0;
		$bytes = 0;
		foreach ( Plugin::instance()->db->list_videos( array( 'status' => 'completed', 'limit' => 500 ) ) as $row ) {
			if ( ! empty( $row['attachment_id'] ) ) {
				$count++;
				$bytes += self::file_size( (int) $row['attachment_id'] );
			}
		}
		return array(
			'count' => $count,
			'bytes' => $bytes,
		);
	}
}
