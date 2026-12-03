<?php
/**
 * RunwayML provider — the free edition's video engine.
 *
 * Contract taken from Runway's official SDK (runwayml/sdk-node): host
 * api.dev.runwayml.com, a mandatory X-Runway-Version header, POST /v1/image_to_video
 * with promptImage / promptText / ratio / duration, and GET /v1/tasks/{id}.
 *
 * One model, 5-second clips. The model id can be changed with the `aipvg_free_runway_model`
 * filter if Runway retires it.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Api;

defined( 'ABSPATH' ) || exit;

class ProviderRunwayml extends ProviderBase {

	const API_VERSION = '2024-11-06';

	/** Ratios Runway's Gen-4 image-to-video models accept. */
	const RATIOS = array( '1280:720', '720:1280', '1104:832', '832:1104', '960:960', '1584:672' );

	public function get_key() {
		return 'runwayml';
	}

	public function get_label() {
		return 'RunwayML';
	}

	public function get_endpoint() {
		return 'https://api.dev.runwayml.com/v1';
	}

	public function get_signup_url() {
		return 'https://dev.runwayml.com/';
	}

	private function model() {
		return (string) apply_filters( 'aipvg_free_runway_model', 'gen4_turbo' );
	}

	private function headers( $key ) {
		return array(
			'Authorization'    => 'Bearer ' . $key,
			'X-Runway-Version' => self::API_VERSION,
			'Content-Type'     => 'application/json',
		);
	}

	public function generate( array $payload ) {
		$key = $this->get_api_key();
		if ( ! $key ) {
			return new \WP_Error( 'aipvg_no_api_key', __( 'RunwayML API key is not configured.', 'liteclip-ai-product-video-generator' ) );
		}
		$image = (string) ( $payload['image_urls'][0] ?? '' );
		if ( ! $image ) {
			return new \WP_Error( 'aipvg_no_image', __( 'RunwayML needs a product image to animate.', 'liteclip-ai-product-video-generator' ) );
		}

		$body = array(
			'model'       => $this->model(),
			'promptImage' => $image,
			'ratio'       => $this->pick_ratio( (int) ( $payload['image_width'] ?? 0 ), (int) ( $payload['image_height'] ?? 0 ), self::RATIOS ),
			'duration'    => (int) $payload['duration'],
		);
		if ( '' !== trim( (string) $payload['prompt'] ) ) {
			$body['promptText'] = mb_substr( (string) $payload['prompt'], 0, 1000 );
		}

		$response = $this->request(
			'POST',
			$this->get_endpoint() . '/image_to_video',
			array( 'headers' => $this->headers( $key ), 'body' => wp_json_encode( $body ), 'timeout' => 45 )
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$id = is_scalar( $response['id'] ?? null ) ? (string) $response['id'] : '';
		if ( ! $id ) {
			return new \WP_Error( 'aipvg_provider_response', __( 'RunwayML did not return a task id.', 'liteclip-ai-product-video-generator' ) );
		}
		return array( 'job_reference' => $id );
	}

	public function poll( $job_reference ) {
		$key = $this->get_api_key();
		if ( ! $key ) {
			return new \WP_Error( 'aipvg_no_api_key', __( 'RunwayML API key is not configured.', 'liteclip-ai-product-video-generator' ) );
		}
		$response = $this->request( 'GET', $this->get_endpoint() . '/tasks/' . rawurlencode( $job_reference ), array( 'headers' => $this->headers( $key ) ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = strtoupper( (string) ( $response['status'] ?? 'PENDING' ) );
		if ( 'SUCCEEDED' === $status ) {
			$url = is_string( $response['output'][0] ?? null ) ? $response['output'][0] : '';
			if ( ! $url ) {
				return array( 'status' => 'failed', 'message' => __( 'RunwayML finished but returned no video URL.', 'liteclip-ai-product-video-generator' ) );
			}
			return array( 'status' => 'completed', 'video_url' => $url, 'thumbnail_url' => '' );
		}
		if ( in_array( $status, array( 'FAILED', 'CANCELLED' ), true ) ) {
			return array(
				'status'  => 'failed',
				'message' => \AIPVG\Free\Core\VideoGenerator::as_text( $response['failure'] ?? '' ) ?: __( 'RunwayML reported failure.', 'liteclip-ai-product-video-generator' ),
			);
		}
		// PENDING, RUNNING and THROTTLED all mean "not yet".
		return array( 'status' => 'pending' );
	}

	public function test_connection( $api_key ) {
		$api_key = $api_key ?: $this->get_api_key();
		if ( ! $api_key ) {
			return new \WP_Error( 'aipvg_no_api_key', __( 'API key required.', 'liteclip-ai-product-video-generator' ) );
		}
		$response = $this->request( 'GET', $this->get_endpoint() . '/organization', array( 'headers' => $this->headers( $api_key ), 'timeout' => 10 ) );
		if ( is_wp_error( $response ) ) {
			return $this->interpret_test_failure( $response );
		}
		return true;
	}
}
