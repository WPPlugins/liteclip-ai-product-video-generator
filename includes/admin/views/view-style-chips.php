<?php
/**
 * Style preset chips above a prompt box.
 *
 * @var string $chips_target CSS selector of the prompt box.
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 *
 * @package AIPVG_Free
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="aipvg-style-chips" data-target="<?php echo esc_attr( $chips_target ); ?>">
	<?php foreach ( \AIPVG\Free\Core\StylePresets::builtin() as $style ) : ?>
		<button type="button" class="aipvg-style-chip" data-prompt="<?php echo esc_attr( $style['prompt'] ); ?>"><?php echo esc_html( $style['label'] ); ?></button>
	<?php endforeach; ?>
</div>
