<?php
/**
 * Per-product and per-batch rate limiter using transients.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class RateLimiter {

	const PER_PRODUCT_WINDOW = MINUTE_IN_SECONDS * 5;
	const PER_PRODUCT_MAX    = 1;
	const GLOBAL_WINDOW      = MINUTE_IN_SECONDS;
	const GLOBAL_MAX         = 10;

	public function can_process_product( $product_id ) {
		$key  = 'aipvg_rl_p_' . (int) $product_id;
		$hits = (int) get_transient( $key );
		if ( $hits >= self::PER_PRODUCT_MAX ) {
			return false;
		}
		set_transient( $key, $hits + 1, self::PER_PRODUCT_WINDOW );
		return true;
	}

	/**
	 * Clear a product's limit, for when someone deliberately retries a failed video.
	 *
	 * @param int $product_id Product id.
	 */
	public function release_product( $product_id ) {
		delete_transient( 'aipvg_rl_p_' . (int) $product_id );
	}

	public function can_process_global() {
		$key  = 'aipvg_rl_global';
		$hits = (int) get_transient( $key );
		if ( $hits >= self::GLOBAL_MAX ) {
			return false;
		}
		set_transient( $key, $hits + 1, self::GLOBAL_WINDOW );
		return true;
	}
}
