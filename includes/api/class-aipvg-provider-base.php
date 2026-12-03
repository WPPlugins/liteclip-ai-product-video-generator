<?php
/**
 * Abstract base provider — concrete providers extend this.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Api;

defined( 'ABSPATH' ) || exit;

abstract class ProviderBase {

	abstract public function get_key();

	abstract public function get_label();

	abstract public function get_endpoint();

	/**
	 * URL where the user can sign up / generate an API key for this provider.
	 * Override per provider; return empty string if no public signup URL exists.
	 */
	public function get_signup_url() {
		return '';
	}

	public function get_api_key() {
		$providers = (array) get_option( 'aipvg_free_providers', array() );
		return (string) ( $providers[ $this->get_key() ]['api_key'] ?? '' );
	}

	/**
	 * Send a generation request.
	 *
	 * @param array $payload { image_urls[], duration, prompt, watermark }
	 * @return array|\WP_Error { job_reference }
	 */
	abstract public function generate( array $payload );

	/**
	 * Poll job status.
	 *
	 * @param string $job_reference
	 * @return array|\WP_Error { status: pending|completed|failed, video_url?, thumbnail_url?, message? }
	 */
	abstract public function poll( $job_reference );

	/**
	 * Verify the API key is valid.
	 */
	abstract public function test_connection( $api_key );

	protected function request( $method, $url, array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'timeout' => 30,
				'headers' => array(),
			)
		);
		$response = wp_remote_request( $url, array_merge( $args, array( 'method' => strtoupper( $method ) ) ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$json = json_decode( $body, true );
		if ( $code >= 400 ) {
			// Some vendors quote the key back in an error, and these messages are stored and shown.
			$message = $this->error_message_from( $json, $body, $code );
			$key     = $this->get_api_key();
			if ( '' !== $key ) {
				$message = str_replace( $key, '***', $message );
			}
			return new \WP_Error( 'aipvg_provider_http', mb_substr( $message, 0, 600 ), array( 'code' => $code ) );
		}
		return is_array( $json ) ? $json : array();
	}

	/**
	 * Turn a failed test-connection request into an honest answer.
	 *
	 * 401/403 means the provider answered and rejected the credentials. No HTTP status at
	 * all means DNS, TLS or a firewall stopped us before the provider ever saw the request —
	 * nothing about the key was verified, so reporting success there would tell the user
	 * their key works when it was never checked. Any other status means the provider
	 * answered without rejecting the key, which is as much as a smoke test can confirm.
	 *
	 * @param \WP_Error $error Error returned by request().
	 * @return true|\WP_Error
	 */
	protected function interpret_test_failure( \WP_Error $error ) {
		$data = $error->get_error_data();
		$code = ( is_array( $data ) && isset( $data['code'] ) ) ? (int) $data['code'] : 0;

		if ( in_array( $code, array( 401, 403 ), true ) ) {
			return new \WP_Error(
				'aipvg_invalid_key',
				sprintf(
					/* translators: %s: AI provider name, e.g. "RunwayML" */
					__( '%s rejected these credentials.', 'liteclip-ai-product-video-generator' ),
					$this->get_label()
				)
			);
		}

		if ( 0 === $code ) {
			return new \WP_Error(
				'aipvg_unreachable',
				sprintf(
					/* translators: %s: AI provider name, e.g. "RunwayML" */
					__( 'Could not reach %s. Check this server\'s outbound connection, then try again.', 'liteclip-ai-product-video-generator' ),
					$this->get_label()
				)
			);
		}

		return true;
	}

	/**
	 * Pull a readable message out of a provider error. RunwayML answers {"error":"…"}; other
	 * shapes are handled so the shop owner sees the vendor's own explanation.
	 *
	 * @param mixed  $json Decoded body.
	 * @param string $body Raw body.
	 * @param int    $code HTTP status.
	 * @return string
	 */
	protected function error_message_from( $json, $body, $code ) {
		if ( is_array( $json ) ) {
			foreach ( array( 'error', 'detail', 'message' ) as $k ) {
				if ( empty( $json[ $k ] ) ) {
					continue;
				}
				$v = $json[ $k ];
				if ( is_string( $v ) ) {
					// Runway adds the failing fields as {"issues":[{"path":[…],"message":"…"}]}.
					if ( ! empty( $json['issues'] ) && is_array( $json['issues'] ) ) {
						$parts = array();
						foreach ( $json['issues'] as $issue ) {
							$path    = implode( '.', (array) ( $issue['path'] ?? array() ) );
							$parts[] = ( $path ? $path . ': ' : '' ) . mb_substr( (string) ( $issue['message'] ?? '' ), 0, 160 );
						}
						$v .= ' — ' . implode( '; ', $parts );
					}
					return $v;
				}
				if ( is_array( $v ) && isset( $v['message'] ) && is_string( $v['message'] ) ) {
					return $v['message'];
				}
				return (string) wp_json_encode( $v );
			}
		}
		$text = trim( wp_strip_all_tags( (string) $body ) );
		return '' !== $text ? mb_substr( $text, 0, 300 ) : 'HTTP ' . (int) $code;
	}

	/**
	 * Choose the aspect ratio closest to the product image's own shape, so a square
	 * product shot is not stretched into a letterbox.
	 *
	 * @param int      $width   Source width (0 when unknown).
	 * @param int      $height  Source height (0 when unknown).
	 * @param string[] $options Accepted ratios as "W:H".
	 * @return string
	 */
	protected function pick_ratio( $width, $height, array $options ) {
		$target = ( $width > 0 && $height > 0 ) ? $width / $height : 1.0;
		$best   = (string) reset( $options );
		$score  = INF;
		foreach ( $options as $option ) {
			$parts = array_map( 'floatval', explode( ':', (string) $option ) );
			if ( 2 !== count( $parts ) || $parts[0] <= 0 || $parts[1] <= 0 ) {
				continue;
			}
			$distance = abs( log( ( $parts[0] / $parts[1] ) / $target ) );
			if ( $distance < $score ) {
				$score = $distance;
				$best  = (string) $option;
			}
		}
		return $best;
	}
}
