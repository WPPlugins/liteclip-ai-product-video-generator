<?php
/**
 * Keeps API keys unreadable in the database.
 *
 * Keys are encrypted with libsodium (WordPress ships it for every PHP build) under a key made from
 * this site's own AUTH salts in wp-config.php. A copy of the database alone, such as a backup or
 * a leaked dump, therefore does not give the keys away. The rest of the plugin never sees any
 * of this: the option is opened when it is read and sealed when it is saved.
 *
 * If the site's salts change, the saved keys can no longer be opened and read as empty, so the
 * shop owner enters them again.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class Secrets {

	/** Marks a sealed value, with the format version. */
	const PREFIX = 'aipvg:1:';

	/** The option holding provider credentials: every field but these is a secret. */
	const PROVIDERS_OPTION = 'aipvg_free_providers';
	const PLAIN_FIELDS     = array( 'model' );

	public static function register_hooks() {
		add_filter( 'option_' . self::PROVIDERS_OPTION, array( __CLASS__, 'open_providers' ) );
		add_filter( 'pre_update_option_' . self::PROVIDERS_OPTION, array( __CLASS__, 'seal_providers' ) );
	}

	/**
	 * Seal one value. Empty and already sealed values come back as they are.
	 *
	 * @param string $plain Value.
	 * @return string
	 */
	public static function seal( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain || self::is_sealed( $plain ) ) {
			return $plain;
		}
		try {
			$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$box   = sodium_crypto_secretbox( $plain, $nonce, self::key() );
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- storage format of an encrypted API key: nonce + ciphertext.
			return self::PREFIX . base64_encode( $nonce . $box );
		} catch ( \Throwable $e ) {
			// A server that cannot encrypt keeps working as before.
			return $plain;
		}
	}

	/**
	 * Open one value. Values saved before encryption was added are returned unchanged.
	 *
	 * @param string $stored Value from the database.
	 * @return string '' when it cannot be opened.
	 */
	public static function open( $stored ) {
		$stored = (string) $stored;
		if ( ! self::is_sealed( $stored ) ) {
			return $stored;
		}
		try {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- storage format of an encrypted API key: nonce + ciphertext.
			$raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true );
			if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
				return '';
			}
			$plain = sodium_crypto_secretbox_open(
				substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
				substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
				self::key()
			);
			return false === $plain ? '' : $plain;
		} catch ( \Throwable $e ) {
			return '';
		}
	}

	public static function is_sealed( $value ) {
		return is_string( $value ) && 0 === strpos( $value, self::PREFIX );
	}

	/**
	 * Clean a key typed or pasted into a settings box. A RunwayML key is plain letters, digits
	 * and underscores, so sanitize_text_field() never changes a real one.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function clean( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		return sanitize_text_field( (string) $value );
	}

	/**
	 * What a settings box shows instead of a saved key.
	 *
	 * @param string $key Saved key.
	 * @return string '' when nothing is saved.
	 */
	public static function hint( $key ) {
		$key = (string) $key;
		if ( '' === $key ) {
			return '';
		}
		$tail = strlen( $key ) >= 12 ? substr( $key, -4 ) : '';
		return str_repeat( '•', 12 ) . $tail;
	}

	/**
	 * @param mixed $value Option value from the database.
	 * @return mixed
	 */
	public static function open_providers( $value ) {
		return self::walk_providers( $value, array( __CLASS__, 'open' ) );
	}

	/**
	 * @param mixed $value Option value about to be saved.
	 * @return mixed
	 */
	public static function seal_providers( $value ) {
		return self::walk_providers( $value, array( __CLASS__, 'seal' ) );
	}

	private static function walk_providers( $value, callable $change ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		foreach ( $value as $slug => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			foreach ( $row as $field => $secret ) {
				if ( is_string( $secret ) && ! in_array( $field, self::PLAIN_FIELDS, true ) ) {
					$value[ $slug ][ $field ] = $change( $secret );
				}
			}
		}
		return $value;
	}

	private static function key() {
		return hash( 'sha256', 'aipvg-secrets|' . wp_salt( 'auth' ), true );
	}
}
