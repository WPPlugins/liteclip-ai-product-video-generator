<?php
/**
 * The video templates. Each one is data for assets/js/micro-video.js, which draws it in the browser
 * from the product's own images, with no AI service involved.
 *
 * Fields: motion, trans, layout, text (how the name and price appear), bg (colours, or 'blur'),
 * accent, font, fx, and optional fine tuning. `slide` is seconds per image.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class Templates {

	const DEFAULT_ID = 'soft-focus';

	/**
	 * Category labels.
	 *
	 * @return array<string,string>
	 */
	public static function categories() {
		return array(
			'clean'    => __( 'Clean', 'liteclip-ai-product-video-generator' ),
			'motion'   => __( 'Motion', 'liteclip-ai-product-video-generator' ),
			'elegant'  => __( 'Elegant', 'liteclip-ai-product-video-generator' ),
			'sale'     => __( 'Sale', 'liteclip-ai-product-video-generator' ),
		);
	}

	/**
	 * Every template, keyed by id.
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$list = array(
			'pure-zoom'         => array( __( 'Pure Zoom', 'liteclip-ai-product-video-generator' ), 'clean', array( 'layout' => 'cover', 'motion' => 'zoomIn', 'trans' => 'fade', 'text' => 'none', 'bg' => array( '#ffffff' ) ) ),
			'soft-focus'        => array( __( 'Soft Focus', 'liteclip-ai-product-video-generator' ), 'clean', array( 'layout' => 'contain', 'motion' => 'breathe', 'trans' => 'fade', 'text' => 'caption', 'bg' => 'blur', 'font' => 'sans' ) ),
			'white-studio'      => array( __( 'White Studio', 'liteclip-ai-product-video-generator' ), 'clean', array( 'layout' => 'contain', 'motion' => 'pop', 'trans' => 'fade', 'text' => 'lower', 'bg' => array( '#ffffff', '#f1f3f5' ), 'blend' => true, 'accent' => '#12a56b', 'bar' => 'rgba(17,24,39,.9)' ) ),
			'quiet-pan'         => array( __( 'Quiet Pan', 'liteclip-ai-product-video-generator' ), 'clean', array( 'layout' => 'cover', 'motion' => 'panLR', 'trans' => 'fade', 'text' => 'pill', 'bg' => array( '#ffffff' ), 'accent' => '#111827' ) ),
			'noir-card'         => array( __( 'Noir Card', 'liteclip-ai-product-video-generator' ), 'clean', array( 'layout' => 'card', 'motion' => 'breathe', 'trans' => 'fade', 'text' => 'lower', 'bg' => array( '#111111', '#2a2a2a' ), 'accent' => '#f5f5f5' ) ),
			'quick-cuts'        => array( __( 'Quick Cuts', 'liteclip-ai-product-video-generator' ), 'motion', array( 'layout' => 'cover', 'motion' => 'mix', 'trans' => 'cut', 'text' => 'pill', 'bg' => array( '#000000' ), 'slide' => 1.1, 'accent' => '#e11d2e', 'tr' => 0.1 ) ),
			'classic-slideshow' => array( __( 'Classic Slideshow', 'liteclip-ai-product-video-generator' ), 'motion', array( 'layout' => 'contain', 'motion' => 'drift', 'trans' => 'slideL', 'text' => 'lower', 'bg' => 'blur' ) ),
			'black-gold'        => array( __( 'Black & Gold', 'liteclip-ai-product-video-generator' ), 'elegant', array( 'layout' => 'card', 'motion' => 'breathe', 'trans' => 'fade', 'text' => 'caption', 'bg' => array( '#0b0b0b', '#1e1a12' ), 'accent' => '#d4af37', 'font' => 'serif', 'fx' => 'shine', 'scrim' => false, 'tr' => 0.8 ) ),
			'flash-sale'        => array( __( 'Flash Sale', 'liteclip-ai-product-video-generator' ), 'sale', array( 'layout' => 'card', 'motion' => 'pop', 'trans' => 'flash', 'text' => 'burst', 'bg' => array( '#e11d2e', '#8f0d1a' ), 'accent' => '#ffd23f', 'onAccent' => '#111111', 'slide' => 1.7, 'tr' => 0.3 ) ),
			'shop-now'          => array( __( 'Shop Now', 'liteclip-ai-product-video-generator' ), 'sale', array( 'layout' => 'contain', 'motion' => 'drift', 'trans' => 'fade', 'text' => 'none', 'bg' => 'blur', 'outro' => true, 'accent' => '#07714b', 'onAccent' => '#ffffff', 'outroBg' => array( '#ffffff' ), 'outroInk' => '#111111' ) ),
		);
		$out = array();
		foreach ( $list as $id => $row ) {
			$out[ $id ] = array_merge(
				$row[2],
				array(
					'id'   => $id,
					'name' => $row[0],
					'cat'  => $row[1],
				)
			);
		}
		return $out;
	}

	/**
	 * One template, or null.
	 *
	 * @param string $id Template id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return $all[ (string) $id ] ?? null;
	}
}
