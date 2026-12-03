<?php
/**
 * @var int   $preselect_product
 * @var array $micro_settings
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;
$preselected_name = '';
if ( $preselect_product && function_exists( 'wc_get_product' ) ) {
	$p = wc_get_product( $preselect_product );
	if ( $p ) {
		$preselected_name = $p->get_name() . ' (#' . $p->get_id() . ')';
	}
}
?>
<div class="aipvg-wrap">
	<header class="aipvg-page-header">
		<div class="aipvg-page-header__icon"><span class="dashicons dashicons-format-video"></span></div>
		<div>
			<h1 class="aipvg-page-header__title"><?php esc_html_e( 'Generate Videos', 'liteclip-ai-product-video-generator' ); ?></h1>
			<p class="aipvg-page-header__subtitle"><?php esc_html_e( 'Make a light video from your product images with a template, or use an AI service.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
	</header>

	<div class="aipvg-mode" role="radiogroup" aria-label="<?php esc_attr_e( 'How to make the video', 'liteclip-ai-product-video-generator' ); ?>">
		<label class="aipvg-mode__card">
			<input type="radio" name="aipvg_mode" value="template" <?php checked( 'ai' !== $micro_settings['default_mode'] ); ?> />
			<span class="aipvg-mode__title"><?php esc_html_e( 'Template', 'liteclip-ai-product-video-generator' ); ?> <span class="aipvg-badge aipvg-badge--success"><?php esc_html_e( 'Free to make', 'liteclip-ai-product-video-generator' ); ?></span></span>
			<span class="aipvg-mode__text"><?php esc_html_e( 'Uses your product images. No AI, no credits, ready in seconds.', 'liteclip-ai-product-video-generator' ); ?></span>
		</label>
		<label class="aipvg-mode__card">
			<input type="radio" name="aipvg_mode" value="ai" <?php checked( 'ai', $micro_settings['default_mode'] ); ?> />
			<span class="aipvg-mode__title"><?php esc_html_e( 'AI', 'liteclip-ai-product-video-generator' ); ?> <span class="aipvg-badge aipvg-badge--warn"><?php esc_html_e( 'Uses credits', 'liteclip-ai-product-video-generator' ); ?></span></span>
			<span class="aipvg-mode__text"><?php esc_html_e( 'An AI service animates your product image. Your provider bills each video.', 'liteclip-ai-product-video-generator' ); ?></span>
		</label>
	</div>

	<div class="aipvg-card aipvg-form">
		<form id="aipvg-generate-form" autocomplete="off">
			<div class="aipvg-field">
				<label for="aipvg-product"><?php esc_html_e( 'Product', 'liteclip-ai-product-video-generator' ); ?></label>
				<input type="hidden" name="product_id" id="aipvg-product-id" value="<?php echo (int) $preselect_product; ?>" />
				<input type="text" id="aipvg-product" class="aipvg-input" placeholder="<?php esc_attr_e( 'Search by product name or ID…', 'liteclip-ai-product-video-generator' ); ?>" value="<?php echo esc_attr( $preselected_name ); ?>" />
				<ul class="aipvg-typeahead" id="aipvg-product-suggestions"></ul>
			</div>

			<div class="aipvg-ai-only">
			<div class="aipvg-field">
				<label for="aipvg-prompt"><?php esc_html_e( 'Style prompt (optional)', 'liteclip-ai-product-video-generator' ); ?></label>
				<?php
				$chips_target = '#aipvg-prompt';
				include AIPVG_FREE_DIR . 'includes/admin/views/view-style-chips.php';
				?>
				<textarea id="aipvg-prompt" name="prompt" class="aipvg-input" rows="3" placeholder="<?php esc_attr_e( 'e.g. cinematic studio lighting, slow rotation', 'liteclip-ai-product-video-generator' ); ?>"></textarea>
				<p class="aipvg-hint"><?php esc_html_e( 'RunwayML makes a 5-second clip from the product image and bills it to your RunwayML account.', 'liteclip-ai-product-video-generator' ); ?></p>
			</div>

			<div class="aipvg-actions-row">
				<button type="submit" class="aipvg-button aipvg-button--primary">
					<?php esc_html_e( 'Generate video', 'liteclip-ai-product-video-generator' ); ?>
				</button>
				<span id="aipvg-generate-status" class="aipvg-status"></span>
			</div>
			</div>
		</form>
	</div>

	<?php include AIPVG_FREE_DIR . 'includes/admin/views/view-micro-studio.php'; ?>
</div>
