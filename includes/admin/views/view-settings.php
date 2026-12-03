<?php
/**
 * @var array  $general
 * @var array  $watermark
 * @var array  $providers
 * @var string $tab
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;
$tabs = array(
	'general'   => __( 'General', 'liteclip-ai-product-video-generator' ),
	'api'       => __( 'API Keys', 'liteclip-ai-product-video-generator' ),
	'display'   => __( 'Product page', 'liteclip-ai-product-video-generator' ),
	'watermark' => __( 'Watermark', 'liteclip-ai-product-video-generator' ),
	'status'    => __( 'System status', 'liteclip-ai-product-video-generator' ),
);
$watermark_settings = wp_parse_args( $watermark, array(
	'enabled' => 0, 'text' => '', 'opacity' => 80, 'color' => '#FFFFFF', 'font_size' => 18,
) );
$general_settings = wp_parse_args( $general, array(
	'default_provider' => 'runwayml',
) );
// The saved key itself is never printed into the page: only a hint that one is saved.
$runway_hint = \AIPVG\Free\Core\Secrets::hint( (string) ( $providers['runwayml']['api_key'] ?? '' ) );
?>
<div class="aipvg-wrap">
	<header class="aipvg-page-header">
		<div class="aipvg-page-header__icon"><span class="dashicons dashicons-admin-generic"></span></div>
		<div>
			<h1 class="aipvg-page-header__title"><?php esc_html_e( 'Settings', 'liteclip-ai-product-video-generator' ); ?></h1>
			<p class="aipvg-page-header__subtitle"><?php esc_html_e( 'Choose your video defaults, the optional RunwayML key, product page and watermark.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
	</header>

	<nav class="aipvg-tabs">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a class="aipvg-tab <?php echo esc_attr( $tab === $key ? 'is-active' : '' ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-settings&tab=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php
	// WordPress prints "Settings saved." by itself only under the core Settings menu.
	settings_errors();
	?>

	<form method="post" action="options.php" class="aipvg-card">
		<?php settings_fields( 'aipvg_free_settings' ); ?>

		<?php if ( 'general' === $tab ) : ?>
			<?php include AIPVG_FREE_DIR . 'includes/admin/views/view-settings-micro.php'; ?>
			<div class="aipvg-field">
				<label for="aipvg-default-provider"><?php esc_html_e( 'Default provider', 'liteclip-ai-product-video-generator' ); ?></label>
				<select id="aipvg-default-provider" name="aipvg_free_general[default_provider]" class="aipvg-input">
					<option value="runwayml" <?php selected( 'runwayml', $general_settings['default_provider'] ); ?>>RunwayML</option>
				</select>
			</div>

			<div class="aipvg-field">
				<label for="aipvg-default-prompt"><?php esc_html_e( 'Default video style (optional)', 'liteclip-ai-product-video-generator' ); ?></label>
				<textarea id="aipvg-default-prompt" name="aipvg_free_general[default_prompt]" class="aipvg-input" rows="3" placeholder="<?php esc_attr_e( 'e.g. Slow orbit on a white studio backdrop, soft even light', 'liteclip-ai-product-video-generator' ); ?>"><?php echo esc_textarea( (string) ( $general['default_prompt'] ?? '' ) ); ?></textarea>
				<p class="aipvg-hint"><?php esc_html_e( 'Used for an AI video whenever the prompt box is left empty.', 'liteclip-ai-product-video-generator' ); ?></p>
			</div>

		<?php elseif ( 'api' === $tab ) : ?>
			<div class="aipvg-field">
				<label for="aipvg-runway-key"><?php esc_html_e( 'RunwayML API key', 'liteclip-ai-product-video-generator' ); ?></label>
				<div class="aipvg-input-group">
					<input id="aipvg-runway-key" name="aipvg_free_providers[runwayml][api_key]" class="aipvg-input aipvg-api-input" data-field="api_key" type="password" value="" placeholder="<?php echo esc_attr( $runway_hint ); ?>" autocomplete="new-password" />
					<button type="button" class="aipvg-toggle-visibility" aria-label="<?php esc_attr_e( 'Show or hide value', 'liteclip-ai-product-video-generator' ); ?>" title="<?php esc_attr_e( 'Show or hide value', 'liteclip-ai-product-video-generator' ); ?>">
						<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
					</button>
					<button type="button" class="aipvg-button aipvg-button--secondary aipvg-test-connection" data-provider="runwayml"><?php esc_html_e( 'Test connection', 'liteclip-ai-product-video-generator' ); ?></button>
					<span class="aipvg-status" data-provider="runwayml"></span>
				</div>
				<?php if ( '' !== $runway_hint ) : ?>
					<p class="aipvg-hint">
						<?php esc_html_e( 'A key is saved. Leave the box empty to keep it, or type a new key to replace it.', 'liteclip-ai-product-video-generator' ); ?>
						<label class="aipvg-key-clear"><input type="checkbox" name="aipvg_free_providers[runwayml][clear]" value="1" /> <?php esc_html_e( 'Remove the saved key', 'liteclip-ai-product-video-generator' ); ?></label>
					</p>
				<?php endif; ?>
				<p class="aipvg-hint">
					<?php esc_html_e( 'Charges are billed by RunwayML, not by this plugin.', 'liteclip-ai-product-video-generator' ); ?>
					<a href="https://dev.runwayml.com/" target="_blank" rel="noopener noreferrer" class="aipvg-signup-link"><?php esc_html_e( 'Get API key →', 'liteclip-ai-product-video-generator' ); ?></a>
				</p>
			</div>

		<?php elseif ( 'display' === $tab ) : ?>
			<?php include AIPVG_FREE_DIR . 'includes/admin/views/view-settings-display.php'; ?>
		<?php elseif ( 'status' === $tab ) : ?>
			<?php include AIPVG_FREE_DIR . 'includes/admin/views/view-settings-status.php'; ?>
		<?php else : ?>
			<div class="aipvg-field">
				<label><input type="checkbox" name="aipvg_free_watermark[enabled]" value="1" <?php checked( ! empty( $watermark_settings['enabled'] ) ); ?> /> <?php esc_html_e( 'Apply text watermark to generated videos', 'liteclip-ai-product-video-generator' ); ?></label>
				<p class="aipvg-hint"><?php esc_html_e( 'Off by default. When enabled, your text is shown in the bottom-right corner of the video player on product pages.', 'liteclip-ai-product-video-generator' ); ?></p>
			</div>
			<div class="aipvg-field">
				<label for="aipvg-wm-text"><?php esc_html_e( 'Watermark text', 'liteclip-ai-product-video-generator' ); ?></label>
				<input id="aipvg-wm-text" type="text" name="aipvg_free_watermark[text]" class="aipvg-input" value="<?php echo esc_attr( $watermark_settings['text'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. your store name', 'liteclip-ai-product-video-generator' ); ?>" />
			</div>
			<div class="aipvg-field-row">
				<div class="aipvg-field">
					<label for="aipvg-wm-color"><?php esc_html_e( 'Color', 'liteclip-ai-product-video-generator' ); ?></label>
					<input id="aipvg-wm-color" type="color" name="aipvg_free_watermark[color]" class="aipvg-input" value="<?php echo esc_attr( $watermark_settings['color'] ); ?>" />
				</div>
				<div class="aipvg-field">
					<label for="aipvg-wm-opacity"><?php esc_html_e( 'Opacity (%)', 'liteclip-ai-product-video-generator' ); ?></label>
					<input id="aipvg-wm-opacity" type="number" min="0" max="100" name="aipvg_free_watermark[opacity]" class="aipvg-input" value="<?php echo (int) $watermark_settings['opacity']; ?>" />
				</div>
				<div class="aipvg-field">
					<label for="aipvg-wm-size"><?php esc_html_e( 'Font size (px)', 'liteclip-ai-product-video-generator' ); ?></label>
					<input id="aipvg-wm-size" type="number" min="8" max="96" name="aipvg_free_watermark[font_size]" class="aipvg-input" value="<?php echo (int) $watermark_settings['font_size']; ?>" />
				</div>
			</div>

		<?php endif; ?>

		<?php if ( 'status' !== $tab ) : ?>
			<div class="aipvg-actions-row">
				<?php submit_button( __( 'Save changes', 'liteclip-ai-product-video-generator' ), 'primary aipvg-button aipvg-button--primary', 'submit', false ); ?>
			</div>
		<?php endif; ?>
	</form>

</div>
