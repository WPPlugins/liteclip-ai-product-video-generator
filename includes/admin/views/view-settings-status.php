<?php
/**
 * Settings → System Status tab.
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 *
 * @package AIPVG_Free
 */

defined( 'ABSPATH' ) || exit;
$insights = \AIPVG\Free\Plugin::instance()->insights;
$checks   = $insights->checks();
$warnings = count( array_filter( $checks, static fn( $c ) => 'good' !== $c['state'] ) );
?>
<p class="aipvg-status-summary aipvg-status-summary--<?php echo esc_attr( $warnings ? 'warn' : 'good' ); ?>">
	<?php
	echo esc_html(
		$warnings
			/* translators: %d: number of items that need attention */
			? sprintf( _n( '%d item needs a look.', '%d items need a look.', $warnings, 'liteclip-ai-product-video-generator' ), $warnings )
			: __( 'Everything looks good.', 'liteclip-ai-product-video-generator' )
	);
	?>
</p>
<ul class="aipvg-status-list">
	<?php foreach ( $checks as $check ) : ?>
		<li class="aipvg-status-row aipvg-status-row--<?php echo esc_attr( $check['state'] ); ?>">
			<span class="aipvg-status-row__label"><?php echo esc_html( $check['label'] ); ?></span>
			<span class="aipvg-status-row__value"><?php echo esc_html( $check['value'] ); ?></span>
			<?php if ( $check['help'] ) : ?>
				<span class="aipvg-status-row__help"><?php echo esc_html( $check['help'] ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
<div class="aipvg-field">
	<label for="aipvg-status-report"><?php esc_html_e( 'Report for support', 'liteclip-ai-product-video-generator' ); ?></label>
	<textarea id="aipvg-status-report" class="aipvg-input" rows="6" readonly><?php echo esc_textarea( $insights->report( $checks ) ); ?></textarea>
	<div class="aipvg-actions-row">
		<button type="button" class="aipvg-button aipvg-button--secondary aipvg-copy" data-copy-from="#aipvg-status-report"><?php esc_html_e( 'Copy report', 'liteclip-ai-product-video-generator' ); ?></button>
		<span class="aipvg-hint"><?php esc_html_e( 'API keys are never included.', 'liteclip-ai-product-video-generator' ); ?></span>
	</div>
</div>
