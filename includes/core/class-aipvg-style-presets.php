<?php
/**
 * Ready-made video styles offered on the Generate Videos page.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free\Core;

defined( 'ABSPATH' ) || exit;

class StylePresets {

	/**
	 * Built-in styles. The prompts go to the video model, so they stay in English.
	 *
	 * @return array<string,array{label:string,prompt:string}>
	 */
	public static function builtin() {
		$keep = ' The product stays exactly as it is in the photo.';
		return array(
			'studio'    => array(
				'label'  => __( 'Studio spin', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Slow, smooth orbit around the product on a seamless white studio backdrop, soft even lighting, gentle reflections on its surface.' . $keep,
			),
			'zoom'      => array(
				'label'  => __( 'Slow zoom', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Slow cinematic push-in towards the product, shallow depth of field, soft shadows, neutral background.' . $keep,
			),
			'lifestyle' => array(
				'label'  => __( 'Lifestyle', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Warm natural morning light in a tidy home setting, the camera drifts slowly past the product resting on a wooden surface, soft background blur.' . $keep,
			),
			'luxury'    => array(
				'label'  => __( 'Luxury', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Dark, elegant set with a single soft spotlight, slow camera glide, fine highlights tracing the edges of the product, calm premium mood.' . $keep,
			),
			'outdoor'   => array(
				'label'  => __( 'Outdoor', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Bright outdoor daylight, a gentle breeze moving nearby leaves, the camera slowly arcs around the product resting on a natural surface.' . $keep,
			),
			'minimal'   => array(
				'label'  => __( 'Minimal', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Clean pastel background, soft even light, the camera holds almost still with a very slight drift, calm and minimal.' . $keep,
			),
			'social'    => array(
				'label'  => __( 'High energy', 'liteclip-ai-product-video-generator' ),
				'prompt' => 'Quick, punchy camera moves with smooth transitions between close-ups of the product, bold lighting, lively social media energy.' . $keep,
			),
		);
	}
}
