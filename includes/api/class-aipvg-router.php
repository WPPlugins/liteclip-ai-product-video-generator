<?php
/**
 * Provider registry — maps provider keys to their handler classes and exposes a "test connection" AJAX route.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Api;

defined( 'ABSPATH' ) || exit;

class Router {

	/** @var ProviderBase[] */
	private $providers = array();

	public function register_hooks() {
		$this->register_provider( 'runwayml', new ProviderRunwayml() );
		$this->providers = apply_filters( 'aipvg_free_providers', $this->providers );

		add_action( 'wp_ajax_aipvg_test_connection', array( $this, 'ajax_test_connection' ) );
	}

	public function register_provider( $key, ProviderBase $provider ) {
		$this->providers[ sanitize_key( $key ) ] = $provider;
	}

	public function get_provider( $key ) {
		$key = sanitize_key( $key );
		if ( isset( $this->providers[ $key ] ) ) {
			return $this->providers[ $key ];
		}
		// Fallback to first registered provider.
		return reset( $this->providers ) ?: new ProviderRunwayml();
	}

	public function get_providers() {
		return $this->providers;
	}

	public function ajax_test_connection() {
		check_ajax_referer( 'aipvg_admin', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'liteclip-ai-product-video-generator' ) ), 403 );
		}
		$key      = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '';
		$api_key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		$provider = $this->get_provider( $key );
		$result   = $provider->test_connection( $api_key );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => __( 'Connection successful.', 'liteclip-ai-product-video-generator' ) ) );
	}
}
