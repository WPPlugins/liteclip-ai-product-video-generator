<?php
/**
 * Orchestrates the lifecycle of a video generation job: queue → provider call → poll → attach.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

use AIPVG\Free\Plugin;
use AIPVG\Free\Api\Router;

defined( 'ABSPATH' ) || exit;

class VideoGenerator {

	/** Length of the AI clip requested from RunwayML, in seconds. */
	const DURATION = AIPVG_FREE_DURATION;

	// Base64 adds a third, and Runway refuses data URIs of about 5 MB.
	const MAX_INLINE_BYTES = 3 * MB_IN_BYTES;

	/**
	 * Create a new video job in the DB and enqueue it for background processing.
	 *
	 * @param array $args { product_id, prompt, provider }
	 * @return int|\WP_Error Inserted video row id or error.
	 */
	public function create_job( array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'product_id' => 0,
				'prompt'     => '',
				'provider'   => '',
			)
		);

		$plugin     = Plugin::instance();
		$product_id = (int) $args['product_id'];
		$product    = wc_get_product( $product_id );
		if ( ! $product ) {
			return new \WP_Error( 'aipvg_invalid_product', __( 'Product not found.', 'liteclip-ai-product-video-generator' ) );
		}

		$image_ids = $this->collect_product_image_ids( $product );
		if ( empty( $image_ids ) ) {
			return new \WP_Error( 'aipvg_no_images', __( 'This product has no images. Add at least one image before generating a video.', 'liteclip-ai-product-video-generator' ) );
		}
		// A template video is made in the browser. Sent here it would go to the AI service and be billed.
		if ( MicroVideo::PROVIDER === sanitize_key( (string) $args['provider'] ) ) {
			return new \WP_Error( 'aipvg_template_job', __( 'Template videos are made on the Generate Videos screen: pick the product and a template there.', 'liteclip-ai-product-video-generator' ) );
		}

		// Validate before the rate limiter: checking it uses up the product's slot, so a refused
		// request would otherwise block its own retry for five minutes with the wrong message.
		if ( ! $plugin->rate_limiter->can_process_product( $product_id ) ) {
			return new \WP_Error( 'aipvg_rate_limited', __( 'This product was processed too recently. Please wait a few minutes.', 'liteclip-ai-product-video-generator' ) );
		}

		$general  = (array) get_option( 'aipvg_free_general', array() );
		$provider = $args['provider'] ?: ( $general['default_provider'] ?? 'runwayml' );
		// An empty box falls back to the shop's default style.
		$prompt = trim( (string) $args['prompt'] );
		if ( '' === $prompt ) {
			$prompt = (string) ( $general['default_prompt'] ?? '' );
		}

		$id = $plugin->db->insert_video(
			array(
				'product_id'       => $product_id,
				'provider'         => sanitize_key( $provider ),
				'status'           => 'pending',
				'source_image_ids' => wp_json_encode( $image_ids ),
				'prompt'           => sanitize_textarea_field( $prompt ),
				'duration'         => self::DURATION,
			)
		);
		if ( ! $id ) {
			return new \WP_Error( 'aipvg_db_failure', __( 'Could not create video job. Please retry.', 'liteclip-ai-product-video-generator' ) );
		}

		$plugin->logger->info( 'video.create', 'Created video job', array( 'id' => $id, 'product_id' => $product_id ) );
		$plugin->queue->enqueue_process( $id );
		return (int) $id;
	}

	/**
	 * Run the provider call for a queued video.
	 */
	public function run( $video_id ) {
		$plugin = Plugin::instance();
		$video  = $plugin->db->get_video( $video_id );
		if ( ! $video || 'pending' !== $video['status'] ) {
			return;
		}
		if ( ! $plugin->rate_limiter->can_process_global() ) {
			$plugin->queue->enqueue_process( $video_id, 60 );
			return;
		}

		$plugin->db->update_video( $video_id, array( 'status' => 'processing' ) );
		try {
			$provider  = $plugin->api_router->get_provider( $video['provider'] );
			$image_ids = (array) json_decode( $video['source_image_ids'], true );
			// Every provider animates one picture, so the rest of the gallery is not encoded.
			$image_urls = array();
			foreach ( $image_ids as $image_id ) {
				$reference = $this->image_reference( $image_id );
				if ( '' !== $reference ) {
					$image_urls[] = $reference;
					break;
				}
			}
			// Runway picks an aspect ratio from the source shape, so pass the first image's size.
			$first_meta = $image_ids ? wp_get_attachment_metadata( (int) reset( $image_ids ) ) : array();
			$payload    = array(
				'image_urls'   => $image_urls,
				'image_width'  => (int) ( $first_meta['width'] ?? 0 ),
				'image_height' => (int) ( $first_meta['height'] ?? 0 ),
				'duration'     => self::DURATION,
				'prompt'       => $video['prompt'],
			);
			$response = $provider->generate( $payload );
			if ( is_wp_error( $response ) ) {
				$this->fail( $video_id, $response->get_error_message() );
				return;
			}
			// The reference comes from the provider's answer: anything but a plain value is not one.
			$reference = $response['job_reference'] ?? '';
			$plugin->db->update_video(
				$video_id,
				array(
					'status'        => 'processing',
					'job_reference' => is_scalar( $reference ) ? (string) $reference : '',
				)
			);
			$plugin->queue->enqueue_poll( $video_id, 30 );
		} catch ( \Throwable $e ) {
			$this->fail( $video_id, $e->getMessage() );
		}
	}

	/**
	 * What to send a provider for one source image.
	 *
	 * The picture goes inside the request as a base64 data URI, because asking the provider to
	 * download it fails in ways a server cannot predict: a private site is unreachable, and a
	 * public one behind Cloudflare or a firewall can answer the provider's data centre with a
	 * 403 while answering everyone else with the image. A URL is the fallback when no copy of
	 * the picture is small enough.
	 *
	 * @param int $attachment_id Image attachment.
	 * @return string Data URI, URL or '' when the image is missing.
	 */
	public function image_reference( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$url           = (string) wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return '';
		}
		/**
		 * Whether to send product images inside the request instead of by URL.
		 *
		 * @param bool $inline        True by default.
		 * @param int  $attachment_id Image attachment.
		 */
		if ( ! apply_filters( 'aipvg_free_inline_images', true, $attachment_id ) ) {
			return $url;
		}
		$file = $this->inline_image_file( $attachment_id );
		if ( '' === $file ) {
			return $url;
		}
		$type = wp_check_filetype( $file );
		$mime = $type['type'] ?: 'image/jpeg';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents,WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a local product image, sent to RunwayML as a data URI (see the readme's External services section).
		return 'data:' . $mime . ';base64,' . base64_encode( (string) file_get_contents( $file ) );
	}

	/**
	 * The best copy of an image that is small enough to send inside a request.
	 *
	 * @param int $attachment_id Image attachment.
	 * @return string File path, or '' when none qualifies.
	 */
	private function inline_image_file( $attachment_id ) {
		$uploads = wp_get_upload_dir();
		foreach ( array( 'large', 'full', 'medium_large', 'medium' ) as $size ) {
			$file = '';
			if ( 'full' === $size ) {
				$file = (string) get_attached_file( $attachment_id );
			} else {
				$copy = image_get_intermediate_size( $attachment_id, $size );
				$file = ! empty( $copy['path'] ) ? trailingslashit( $uploads['basedir'] ) . $copy['path'] : '';
			}
			if ( $file && is_readable( $file ) && filesize( $file ) <= self::MAX_INLINE_BYTES ) {
				return $file;
			}
		}
		return '';
	}

	public function poll( $video_id ) {
		$plugin = Plugin::instance();
		$video  = $plugin->db->get_video( $video_id );
		if ( ! $video || 'processing' !== $video['status'] ) {
			return;
		}
		try {
			$provider = $plugin->api_router->get_provider( $video['provider'] );
			$status   = $provider->poll( $video['job_reference'] );
			if ( is_wp_error( $status ) ) {
				$this->fail( $video_id, $status->get_error_message() );
				return;
			}
			if ( 'completed' === $status['status'] ) {
				$this->finalize( $video_id, $status );
			} elseif ( 'failed' === $status['status'] ) {
				$this->fail( $video_id, self::as_text( $status['message'] ?? '' ) ?: __( 'Provider reported failure.', 'liteclip-ai-product-video-generator' ) );
			} else {
				$plugin->queue->enqueue_poll( $video_id, 30 );
			}
		} catch ( \Throwable $e ) {
			$this->fail( $video_id, $e->getMessage() );
		}
	}

	private function finalize( $video_id, array $status ) {
		$plugin = Plugin::instance();
		$video  = $plugin->db->get_video( $video_id );
		if ( ! $video ) {
			return;
		}

		$video_url     = (string) ( $status['video_url'] ?? '' );
		$thumbnail_url = (string) ( $status['thumbnail_url'] ?? '' );
		$attachment_id = 0;

		// RunwayML's output links expire, so the shop must play its own Media Library copy. Without
		// that copy the product page would show a player that stops working, loaded from RunwayML.
		$attachment_id = '' !== $video_url ? $this->sideload_video( $video_url, (int) $video['product_id'] ) : new \WP_Error( 'aipvg_no_url', __( 'RunwayML returned no video link.', 'liteclip-ai-product-video-generator' ) );
		$local_url     = is_wp_error( $attachment_id ) ? '' : (string) wp_get_attachment_url( (int) $attachment_id );
		if ( is_wp_error( $attachment_id ) || '' === $local_url ) {
			$reason = is_wp_error( $attachment_id ) ? $attachment_id->get_error_message() : __( 'the saved file has no address', 'liteclip-ai-product-video-generator' );
			/* translators: %s: error message from the download */
			$this->fail( $video_id, sprintf( __( 'The video was generated but could not be saved to the Media Library: %s', 'liteclip-ai-product-video-generator' ), $reason ) );
			return;
		}
		$video_url = $local_url;

		$update = array(
			'status'        => 'completed',
			'video_url'     => $video_url,
			'thumbnail_url' => $thumbnail_url,
			'attachment_id' => (int) $attachment_id,
		);
		// Record the length actually delivered; some models ignore the requested duration.
		$meta = wp_get_attachment_metadata( (int) $attachment_id );
		if ( ! empty( $meta['length'] ) ) {
			$update['duration'] = (int) $meta['length'];
		}
		$plugin->db->update_video( $video_id, $update );

		$plugin->woocommerce->attach_video_to_product(
			(int) $video['product_id'],
			$video_url,
			(int) $attachment_id,
			$thumbnail_url
		);

		$plugin->logger->info( 'video.complete', 'Video generation complete', array( 'id' => $video_id ) );
		do_action( 'aipvg_free_video_completed', $video_id );
	}

	/**
	 * Queue a failed video again and drop the failed row.
	 *
	 * @param int $video_id Failed video.
	 * @return int|\WP_Error New video id.
	 */
	public function retry( $video_id ) {
		$plugin = Plugin::instance();
		$video  = $plugin->db->get_video( (int) $video_id );
		if ( ! $video || 'failed' !== $video['status'] ) {
			return new \WP_Error( 'aipvg_not_failed', __( 'Only a failed video can be retried.', 'liteclip-ai-product-video-generator' ) );
		}
		// The failed attempt used the product's rate-limit slot, and this is a deliberate click.
		$plugin->rate_limiter->release_product( (int) $video['product_id'] );
		$new_id = $this->create_job(
			array(
				'product_id' => (int) $video['product_id'],
				'prompt'     => (string) $video['prompt'],
				'provider'   => (string) $video['provider'],
			)
		);
		if ( ! is_wp_error( $new_id ) ) {
			$plugin->db->delete_video( (int) $video_id );
		}
		return $new_id;
	}

	/**
	 * Delete a video: its row, its Media Library file, and its place on the product page.
	 * If the product has an older finished video, that one takes over.
	 *
	 * @param int $video_id Video.
	 * @return bool
	 */
	public function remove( $video_id ) {
		$plugin = Plugin::instance();
		$video  = $plugin->db->get_video( (int) $video_id );
		if ( ! $video ) {
			return false;
		}
		$plugin->db->delete_video( (int) $video_id );
		$plugin->woocommerce->detach_video( (int) $video['product_id'], (string) $video['video_url'] );
		if ( ! empty( $video['attachment_id'] ) ) {
			wp_delete_attachment( (int) $video['attachment_id'], true );
		}
		return true;
	}

	/**
	 * A provider's message as text. Vendors sometimes send an object where a string is expected.
	 *
	 * @param mixed $value Message.
	 * @return string
	 */
	public static function as_text( $value ) {
		if ( is_scalar( $value ) ) {
			return trim( (string) $value );
		}
		return null === $value || array() === $value ? '' : (string) wp_json_encode( $value );
	}

	private function fail( $video_id, $message ) {
		$message = mb_substr( wp_strip_all_tags( self::as_text( $message ) ), 0, 1000 );
		$plugin  = Plugin::instance();
		$plugin->db->update_video(
			$video_id,
			array(
				'status'        => 'failed',
				'error_message' => (string) $message,
			)
		);
		$plugin->logger->error( 'video.fail', (string) $message, array( 'id' => $video_id ) );
		do_action( 'aipvg_free_video_failed', $video_id, $message );
	}

	public function collect_product_image_ids( \WC_Product $product ) {
		$ids = array();
		if ( $featured = $product->get_image_id() ) {
			$ids[] = (int) $featured;
		}
		foreach ( $product->get_gallery_image_ids() as $gid ) {
			$ids[] = (int) $gid;
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	private function sideload_video( $url, $product_id ) {
		// A finished video is fetched by the background queue (Action Scheduler or WP-Cron), a
		// request in which WordPress has not loaded these functions.
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = download_url( $url, 60 );
		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}
		$file_array = array(
			'name'     => 'aipvg-video-' . $product_id . '-' . wp_generate_uuid4() . '.mp4',
			'tmp_name' => $tmp,
		);
		// media_handle_sideload() is in media.php. It reads the video's details with
		// wp_generate_attachment_metadata(), which is in image.php.
		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		$id = media_handle_sideload( $file_array, $product_id );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return $id;
		}
		if ( ! empty( MicroVideo::settings()['light_ai'] ) ) {
			// The admin's browser makes it lighter on the next plugin screen.
			update_post_meta( (int) $id, MicroVideo::META_LIGHT_PENDING, 1 );
		}
		return (int) $id;
	}
}
