<?php
/**
 * Swatch group template — renders one attribute's swatch set.
 *
 * @var array<string, mixed> $group      Group data.
 * @var string               $type       Swatch type slug.
 * @var string               $attribute  Attribute form name.
 * @var string               $label_html Pre-rendered label HTML.
 * @var string               $label_id   Element id of the label, when rendered.
 * @var string               $group_label Plain-text attribute label.
 * @var string               $items_html Pre-rendered swatch items.
 * @var string               $clear_html Pre-rendered clear link.
 * @var string               $more_html  Pre-rendered "+N more" indicator.
 * @var array<string, mixed> $settings   Plugin settings.
 * @var string               $context    Render context (single|loop).
 * @var string               $size_style Optional inline size custom properties.
 * @var string               $group_layout Resolved group layout (inline|grid).
 * @var string               $layout_style Optional inline grid custom properties.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
 exit;
}

$group_layout = isset( $group_layout ) ? (string) $group_layout : 'inline';
$layout_style = isset( $layout_style ) ? (string) $layout_style : '';

$group_classes = array(
 'bpaswc-swatch-group',
 'bpaswc-swatch-group--' . sanitize_html_class( $type ),
 'bpaswc-swatch-group--' . sanitize_html_class( $context ),
);

if ( 'grid' === $group_layout ) {
	$group_classes[] = 'bpaswc-swatch-group--grid';
}

$size_style = isset( $size_style ) ? (string) $size_style : '';
$style_attr = '' !== ( $size_style . $layout_style ) ? ' style="' . esc_attr( $size_style . $layout_style ) . '"' : '';

// Give the group an accessible name: prefer the rendered label element, else
// the plain label text, else nothing (the group stays unnamed).
$label_id    = isset( $label_id ) ? (string) $label_id : '';
$group_label = isset( $group_label ) ? (string) $group_label : '';
$group_aria  = '';
if ( '' !== $label_id ) {
	$group_aria = ' aria-labelledby="' . esc_attr( $label_id ) . '"';
} elseif ( '' !== $group_label ) {
	$group_aria = ' aria-label="' . esc_attr( $group_label ) . '"';
}
?>
<div class="<?php echo esc_attr( implode( ' ', $group_classes ) ); ?>" role="group" data-attribute="<?php echo esc_attr( $attribute ); ?>" data-type="<?php echo esc_attr( $type ); ?>"<?php echo $group_aria; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?><?php echo $style_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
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
