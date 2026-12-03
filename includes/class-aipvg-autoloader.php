<?php
/**
 * PSR-4 style autoloader for the free plugin.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free;

defined( 'ABSPATH' ) || exit;

class Autoloader {

	const NAMESPACE_PREFIX = 'AIPVG\\Free\\';

	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	public static function autoload( $class ) {
		if ( 0 !== strpos( $class, self::NAMESPACE_PREFIX ) ) {
			return;
		}
		$relative = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
		$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
		$parts    = explode( DIRECTORY_SEPARATOR, $relative );
		$file     = array_pop( $parts );
		$file     = 'class-aipvg-' . strtolower( preg_replace( '/(?<!^)([A-Z])/', '-$1', $file ) ) . '.php';
		$dir      = $parts ? strtolower( implode( DIRECTORY_SEPARATOR, $parts ) ) . DIRECTORY_SEPARATOR : '';
		$path     = AIPVG_FREE_DIR . 'includes' . DIRECTORY_SEPARATOR . $dir . $file;
		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
