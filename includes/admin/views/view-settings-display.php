<?php
/**
 * Settings → Product page tab.
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 *
 * @package AIPVG_Free
 */

defined( 'ABSPATH' ) || exit;
$display = \AIPVG\Free\Core\WooCommerce::display_settings();
$places  = array(
	'auto'   => \AIPVG\Free\Core\WooCommerce::theme_section()
		? __( "Automatic: your theme's Product Video section", 'liteclip-ai-product-video-generator' )
		: __( 'Automatic: above the add-to-cart area', 'liteclip-ai-product-video-generator' ),
	'below'  => __( 'Below the product summary', 'liteclip-ai-product-video-generator' ),
	'tab'    => __( 'In its own product tab', 'liteclip-ai-product-video-generator' ),
	'manual' => __( 'Only where I place the shortcode', 'liteclip-ai-product-video-generator' ),
);
?>
<div class="aipvg-field">
	<label for="aipvg-display-placement"><?php esc_html_e( 'Where the video appears', 'liteclip-ai-product-video-generator' ); ?></label>
	<select id="aipvg-display-placement" name="aipvg_free_display[placement]" class="aipvg-input">
		<?php foreach ( $places as $place => $place_label ) : ?>
			<option value="<?php echo esc_attr( $place ); ?>" <?php selected( $place, $display['placement'] ); ?>><?php echo esc_html( $place_label ); ?></option>
		<?php endforeach; ?>
	</select>
	<p class="aipvg-hint">
		<?php esc_html_e( 'Page builders such as Elementor can skip some of these spots. If the video does not show, add this shortcode to the template:', 'liteclip-ai-product-video-generator' ); ?>
		<code>[aipvg_product_video]</code>
	</p>
</div>
<div class="aipvg-field">
	<label for="aipvg-display-heading"><?php esc_html_e( 'Heading above the video (optional)', 'liteclip-ai-product-video-generator' ); ?></label>
	<input id="aipvg-display-heading" type="text" name="aipvg_free_display[heading]" class="aipvg-input" maxlength="80" value="<?php echo esc_attr( $display['heading'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. See it in action', 'liteclip-ai-product-video-generator' ); ?>" />
	<p class="aipvg-hint"><?php esc_html_e( 'In a product tab, this becomes the tab name.', 'liteclip-ai-product-video-generator' ); ?></p>
</div>
<div class="aipvg-field">
	<label><?php esc_html_e( 'Player', 'liteclip-ai-product-video-generator' ); ?></label>
	<div class="aipvg-checks">
		<label><input type="checkbox" name="aipvg_free_display[controls]" value="1" <?php checked( ! empty( $display['controls'] ) ); ?> /> <?php esc_html_e( 'Show play, pause and volume controls', 'liteclip-ai-product-video-generator' ); ?></label>
		<label><input type="checkbox" name="aipvg_free_display[autoplay]" value="1" <?php checked( ! empty( $display['autoplay'] ) ); ?> /> <?php esc_html_e( 'Autoplay without sound', 'liteclip-ai-product-video-generator' ); ?></label>
		<label><input type="checkbox" name="aipvg_free_display[loop]" value="1" <?php checked( ! empty( $display['loop'] ) ); ?> /> <?php esc_html_e( 'Loop the video', 'liteclip-ai-product-video-generator' ); ?></label>
	</div>
	<p class="aipvg-hint"><?php esc_html_e( 'Browsers only autoplay muted videos. A video with neither controls nor autoplay could never start, so controls stay on in that case.', 'liteclip-ai-product-video-generator' ); ?></p>
</div>
<div class="aipvg-field">
	<label><?php esc_html_e( 'Search engines', 'liteclip-ai-product-video-generator' ); ?></label>
	<div class="aipvg-checks">
		<label><input type="checkbox" name="aipvg_free_display[schema]" value="1" <?php checked( ! empty( $display['schema'] ) ); ?> /> <?php esc_html_e( 'Describe the video to search engines (VideoObject structured data)', 'liteclip-ai-product-video-generator' ); ?></label>
	</div>
	<p class="aipvg-hint"><?php esc_html_e( 'Added only on pages where the video actually shows, and only when the product has an image to use as the thumbnail.', 'liteclip-ai-product-video-generator' ); ?></p>
</div>
