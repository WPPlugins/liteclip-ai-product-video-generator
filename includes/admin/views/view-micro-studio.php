<?php
/**
 * Template gallery, preview and options on the Generate screen.
 *
 * @var array $micro_settings
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;

use AIPVG\Free\Core\MicroVideo;

$micro_sizes = array(
	'ultra'    => __( 'Ultra light (480 px)', 'liteclip-ai-product-video-generator' ),
	'light'    => __( 'Light (640 px)', 'liteclip-ai-product-video-generator' ),
);
$micro_shapes = array(
	'square'    => __( 'Square', 'liteclip-ai-product-video-generator' ),
	'portrait'  => __( 'Portrait 4:5', 'liteclip-ai-product-video-generator' ),
	'landscape' => __( 'Landscape 16:9', 'liteclip-ai-product-video-generator' ),
	'vertical'  => __( 'Vertical 9:16', 'liteclip-ai-product-video-generator' ),
);
?>
<div class="aipvg-card aipvg-studio aipvg-template-only" id="aipvg-studio">
	<div class="notice notice-error inline" id="aipvg-micro-unsupported" hidden><p></p></div>
	<div class="aipvg-keep-open">
		<span class="dashicons dashicons-warning" aria-hidden="true"></span>
		<span><strong><?php esc_html_e( 'Keep this tab open while videos are being made.', 'liteclip-ai-product-video-generator' ); ?></strong> <?php esc_html_e( 'This browser tab makes them. You can switch to other tabs or windows, but closing this one or leaving this page stops it. About a second per video.', 'liteclip-ai-product-video-generator' ); ?></span>
	</div>
	<div class="aipvg-studio__layout">
		<div>
			<h2 class="aipvg-card__title"><?php esc_html_e( 'Choose a template', 'liteclip-ai-product-video-generator' ); ?></h2>
			<div class="aipvg-chips" id="aipvg-template-cats"></div>
			<div class="aipvg-template-grid" id="aipvg-template-grid"></div>
			<p class="aipvg-hint">
				<?php esc_html_e( 'Each video is 5 seconds long and has no sound. The separate Pro edition has 50 templates, longer videos and bulk making.', 'liteclip-ai-product-video-generator' ); ?>
				<a class="aipvg-signup-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-upgrade' ) ); ?>"><?php esc_html_e( 'About Pro →', 'liteclip-ai-product-video-generator' ); ?></a>
			</p>
		</div>
		<div class="aipvg-studio__side">
			<canvas class="aipvg-studio__preview" id="aipvg-micro-preview" width="320" height="320"></canvas>
			<div class="aipvg-field">
				<label for="aipvg-micro-quality"><?php esc_html_e( 'File size', 'liteclip-ai-product-video-generator' ); ?></label>
				<select id="aipvg-micro-quality" class="aipvg-input">
					<?php foreach ( $micro_sizes as $size_key => $size_label ) : ?>
						<option value="<?php echo esc_attr( $size_key ); ?>" <?php selected( $size_key, $micro_settings['micro_quality'] ); ?>><?php echo esc_html( $size_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="aipvg-hint" id="aipvg-micro-estimate"></p>
			</div>
			<div class="aipvg-field">
				<label for="aipvg-micro-shape"><?php esc_html_e( 'Shape', 'liteclip-ai-product-video-generator' ); ?></label>
				<select id="aipvg-micro-shape" class="aipvg-input">
					<?php foreach ( $micro_shapes as $shape_key => $shape_label ) : ?>
						<option value="<?php echo esc_attr( $shape_key ); ?>" <?php selected( $shape_key, $micro_settings['micro_shape'] ); ?>><?php echo esc_html( $shape_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="aipvg-field">
				<div class="aipvg-checks">
					<label><input type="checkbox" id="aipvg-micro-name" <?php checked( ! empty( $micro_settings['micro_name'] ) ); ?> /> <?php esc_html_e( 'Product name', 'liteclip-ai-product-video-generator' ); ?></label>
					<label><input type="checkbox" id="aipvg-micro-price" <?php checked( ! empty( $micro_settings['micro_price'] ) ); ?> /> <?php esc_html_e( 'Price', 'liteclip-ai-product-video-generator' ); ?></label>
					<label><input type="checkbox" id="aipvg-micro-badge" <?php checked( ! empty( $micro_settings['micro_badge'] ) ); ?> /> <?php esc_html_e( 'Sale badge', 'liteclip-ai-product-video-generator' ); ?></label>
					<label><input type="checkbox" id="aipvg-micro-outro" <?php checked( ! empty( $micro_settings['micro_outro'] ) ); ?> /> <?php esc_html_e( 'End card', 'liteclip-ai-product-video-generator' ); ?></label>
				</div>
			</div>
			<div class="aipvg-actions-row">
				<button type="button" class="aipvg-button aipvg-button--primary" id="aipvg-micro-go"><?php esc_html_e( 'Make video', 'liteclip-ai-product-video-generator' ); ?></button>
			</div>
			<div class="aipvg-progress" id="aipvg-micro-progress" hidden><span class="aipvg-progress__bar"></span></div>
			<p class="aipvg-status" id="aipvg-micro-status"></p>
			<div class="aipvg-micro-result" id="aipvg-micro-result"></div>
			<ul class="aipvg-micro-log" id="aipvg-micro-log"></ul>
		</div>
	</div>
</div>
