<?php
/**
 * Default choices for micro videos, on the General settings tab.
 *
 * @var array $general
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;

use AIPVG\Free\Core\MicroVideo;
use AIPVG\Free\Core\Templates;

$micro = MicroVideo::settings();
$sizes = array(
	'ultra'    => __( 'Ultra light: 480 px, about 200 KB', 'liteclip-ai-product-video-generator' ),
	'light'    => __( 'Light: 640 px, about 350 KB', 'liteclip-ai-product-video-generator' ),
);
$shapes = array(
	'square'    => __( 'Square', 'liteclip-ai-product-video-generator' ),
	'portrait'  => __( 'Portrait 4:5', 'liteclip-ai-product-video-generator' ),
	'landscape' => __( 'Landscape 16:9', 'liteclip-ai-product-video-generator' ),
	'vertical'  => __( 'Vertical 9:16', 'liteclip-ai-product-video-generator' ),
);
?>
<input type="hidden" name="aipvg_free_general[micro_form]" value="1" />
<div class="aipvg-field-row">
	<div class="aipvg-field">
		<label for="aipvg-default-mode"><?php esc_html_e( 'How to make videos', 'liteclip-ai-product-video-generator' ); ?></label>
		<select id="aipvg-default-mode" name="aipvg_free_general[default_mode]" class="aipvg-input">
			<option value="template" <?php selected( 'template', $micro['default_mode'] ); ?>><?php esc_html_e( 'Templates: no AI, no credits', 'liteclip-ai-product-video-generator' ); ?></option>
			<option value="ai" <?php selected( 'ai', $micro['default_mode'] ); ?>><?php esc_html_e( 'AI: uses your provider credits', 'liteclip-ai-product-video-generator' ); ?></option>
		</select>
	</div>
	<div class="aipvg-field">
		<label for="aipvg-default-template"><?php esc_html_e( 'Default template', 'liteclip-ai-product-video-generator' ); ?></label>
		<select id="aipvg-default-template" name="aipvg_free_general[default_template]" class="aipvg-input">
			<?php foreach ( Templates::all() as $template ) : ?>
				<option value="<?php echo esc_attr( $template['id'] ); ?>" <?php selected( $template['id'], $micro['default_template'] ); ?>><?php echo esc_html( $template['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
</div>
<div class="aipvg-field-row">
	<div class="aipvg-field">
		<label for="aipvg-micro-quality"><?php esc_html_e( 'File size', 'liteclip-ai-product-video-generator' ); ?></label>
		<select id="aipvg-micro-quality" name="aipvg_free_general[micro_quality]" class="aipvg-input">
			<?php foreach ( $sizes as $size_key => $size_label ) : ?>
				<option value="<?php echo esc_attr( $size_key ); ?>" <?php selected( $size_key, $micro['micro_quality'] ); ?>><?php echo esc_html( $size_label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="aipvg-field">
		<label for="aipvg-micro-shape"><?php esc_html_e( 'Shape', 'liteclip-ai-product-video-generator' ); ?></label>
		<select id="aipvg-micro-shape" name="aipvg_free_general[micro_shape]" class="aipvg-input">
			<?php foreach ( $shapes as $shape_key => $shape_label ) : ?>
				<option value="<?php echo esc_attr( $shape_key ); ?>" <?php selected( $shape_key, $micro['micro_shape'] ); ?>><?php echo esc_html( $shape_label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
</div>
<div class="aipvg-field">
	<label><?php esc_html_e( 'Show on template videos', 'liteclip-ai-product-video-generator' ); ?></label>
	<div class="aipvg-checks">
		<label><input type="checkbox" name="aipvg_free_general[micro_name]" value="1" <?php checked( ! empty( $micro['micro_name'] ) ); ?> /> <?php esc_html_e( 'Product name', 'liteclip-ai-product-video-generator' ); ?></label>
		<label><input type="checkbox" name="aipvg_free_general[micro_price]" value="1" <?php checked( ! empty( $micro['micro_price'] ) ); ?> /> <?php esc_html_e( 'Price', 'liteclip-ai-product-video-generator' ); ?></label>
		<label><input type="checkbox" name="aipvg_free_general[micro_badge]" value="1" <?php checked( ! empty( $micro['micro_badge'] ) ); ?> /> <?php esc_html_e( 'Sale badge', 'liteclip-ai-product-video-generator' ); ?></label>
		<label><input type="checkbox" name="aipvg_free_general[micro_outro]" value="1" <?php checked( ! empty( $micro['micro_outro'] ) ); ?> /> <?php esc_html_e( 'End card', 'liteclip-ai-product-video-generator' ); ?></label>
	</div>
</div>
<div class="aipvg-field">
	<label><input type="checkbox" name="aipvg_free_general[light_ai]" value="1" <?php checked( ! empty( $micro['light_ai'] ) ); ?> /> <?php esc_html_e( 'Make videos from AI services light too', 'liteclip-ai-product-video-generator' ); ?></label>
	<p class="aipvg-hint"><?php esc_html_e( 'New AI videos are shrunk to the file size above in your browser, the next time you open a plugin screen, and lose their sound.', 'liteclip-ai-product-video-generator' ); ?></p>
</div>
<hr class="aipvg-divider" />
