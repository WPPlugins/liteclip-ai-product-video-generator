<?php
/**
 * Watermark: an optional text mark in the bottom-right corner of the storefront player.
 * Off by default (wp.org guideline 10).
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class Watermark {

	/** Player width the size setting is designed against. */
	const REFERENCE_WIDTH = 600;

	/** Attachment meta set when the mark is already part of the file (shared with Pro). */
	const META_BURNED = '_aipvg_watermark_burned';

	public function get_settings() {
		$settings = (array) get_option( 'aipvg_free_watermark', array() );
		$defaults = array(
			'enabled'   => 0, // wp.org guideline 10 — credits/watermarks must default to off.
			'text'      => '',
			'opacity'   => 80,
			'color'     => '#FFFFFF',
			'font_size' => 18,
		);
		return wp_parse_args( $settings, $defaults );
	}

	public function build_overlay_payload() {
		$settings = $this->get_settings();
		if ( empty( $settings['enabled'] ) || '' === trim( (string) $settings['text'] ) ) {
			return null;
		}
		return array(
			'type'      => 'text',
			'text'      => sanitize_text_field( $settings['text'] ),
			'opacity'   => max( 0, min( 100, (int) $settings['opacity'] ) ) / 100,
			'color'     => sanitize_hex_color( $settings['color'] ) ?: '#FFFFFF',
			'font_size' => max( 8, min( 96, (int) $settings['font_size'] ) ),
		);
	}

	/**
	 * Markup for the storefront overlay, or '' when there is nothing to draw.
	 *
	 * @return string
	 */
	public function overlay_html() {
		$wm = $this->build_overlay_payload();
		if ( ! $wm ) {
			return '';
		}
		// Size is in px on a 600px-wide player; container units keep that proportion at any width.
		return sprintf(
			'<span class="aipvg-wm aipvg-wm--text aipvg-wm--%1$s" aria-hidden="true" style="opacity:%2$s;color:%3$s;font-size:%4$s">%5$s</span>',
			'bottom-right',
			esc_attr( (string) $wm['opacity'] ),
			esc_attr( $wm['color'] ),
			esc_attr( 'calc(' . ( $wm['font_size'] / self::REFERENCE_WIDTH * 100 ) . 'cqw)' ),
			esc_html( $wm['text'] )
		);
	}

	/**
	 * Storefront CSS for the player frame and the overlay.
	 *
	 * @return string
	 */
	public static function frontend_css() {
		// The width matters: .aipvg-player has inline-size containment, so inside a flex column
		// (every Elementor widget wrap) it would otherwise shrink to nothing.
		return '.aipvg-product-video{width:100%;margin-bottom:1.5em;}'
			. '.aipvg-product-video__title{margin:0 0 .5em;}'
			. '.aipvg-player{position:relative;display:block;width:100%;max-width:600px;container-type:inline-size;line-height:0;}'
			. '.aipvg-player video{display:block;width:100%;border-radius:8px;}'
			. '.aipvg-wm{position:absolute;pointer-events:none;user-select:none;z-index:2;line-height:1.1;}'
			. '.aipvg-wm--text{font-weight:600;white-space:nowrap;text-shadow:0 1px 3px rgba(0,0,0,.45);}'
			// Bottom sits above the browser's control bar.
			. '.aipvg-wm--bottom-right{bottom:max(14%,60px);right:4%;}';
	}
}
