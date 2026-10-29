<?php
/**
 * Swatch group template — renders one attribute's swatch set.
 *
 * @var array<string, mixed> $group      Group data.
 * @var string               $type       Swatch type slug.
 * @var string               $attribute  Attribute form name.
 * @var string               $label_html Pre-rendered label HTML.
 * @var string               $items_html Pre-rendered swatch items.
 * @var string               $clear_html Pre-rendered clear link.
 * @var string               $more_html  Pre-rendered "+N more" indicator.
 * @var array<string, mixed> $settings   Plugin settings.
 * @var string               $context    Render context (single|loop).
 * @var string               $size_style Optional inline size custom properties.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
 exit;
}

$group_classes = array(
 'bpaswc-swatch-group',
 'bpaswc-swatch-group--' . sanitize_html_class( $type ),
 'bpaswc-swatch-group--' . sanitize_html_class( $context ),
);

$size_style = isset( $size_style ) ? (string) $size_style : '';
$style_attr = '' !== $size_style ? ' style="' . esc_attr( $size_style ) . '"' : '';
?>
<div class="<?php echo esc_attr( implode( ' ', $group_classes ) ); ?>" data-attribute="<?php echo esc_attr( $attribute ); ?>" data-type="<?php echo esc_attr( $type ); ?>"<?php echo $style_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
	<?php if ( ! empty( $label_html ) ) : ?>
		<span class="bpaswc-swatch-group__header">
			<?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
		</span>
	<?php endif; ?>

	<div class="bpaswc-swatch-group__items">
		<?php echo $items_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within the type renderer. ?>
		<?php echo $more_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
	</div>

	<?php echo $clear_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped. ?>
</div>
