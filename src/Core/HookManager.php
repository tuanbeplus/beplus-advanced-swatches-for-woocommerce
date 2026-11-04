<?php
/**
 * HookManager — constants for all plugin hooks, actions, and filters.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Core
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HookManager {

	// Service/extension hooks.
	public const SERVICES              = 'beplus_advanced_swatches.services';
	public const BLOCKS                = 'beplus_advanced_swatches.blocks';

	// Swatch type registry.
	public const SWATCH_TYPES          = 'beplus_advanced_swatches.swatch_types';

	// Render filters.
	public const FILTER_SWATCH_HTML       = 'beplus_advanced_swatches.swatch_html';
	public const FILTER_SWATCH_WRAPPER    = 'beplus_advanced_swatches.swatch_wrapper';
	public const FILTER_SWATCH_GROUP      = 'beplus_advanced_swatches.swatch_group';
	public const FILTER_TOOLTIP_HTML      = 'beplus_advanced_swatches.tooltip_html';
	public const FILTER_SWATCH_CLASSES    = 'beplus_advanced_swatches.swatch_classes';
	public const FILTER_LOOP_POSITION     = 'beplus_advanced_swatches.loop_position';
	public const FILTER_SWATCH_DATA       = 'beplus_advanced_swatches.swatch_data';
	public const FILTER_SWATCH_IMAGE      = 'beplus_advanced_swatches.swatch_image';
	public const FILTER_ATTR_LOOP_VISIBLE = 'beplus_advanced_swatches.attribute_loop_visible';

	// Action hooks.
	public const ACTION_BEFORE_SWATCHES     = 'beplus_advanced_swatches.before_swatches';
	public const ACTION_AFTER_SWATCHES      = 'beplus_advanced_swatches.after_swatches';
	public const ACTION_BEFORE_SWATCH_GROUP = 'beplus_advanced_swatches.before_swatch_group';
	public const ACTION_AFTER_SWATCH_GROUP  = 'beplus_advanced_swatches.after_swatch_group';
	public const ACTION_BEFORE_SWATCH_ITEM  = 'beplus_advanced_swatches.before_swatch_item';
	public const ACTION_AFTER_SWATCH_ITEM   = 'beplus_advanced_swatches.after_swatch_item';
	public const ACTION_BEFORE_TOOLTIP      = 'beplus_advanced_swatches.before_tooltip';
	public const ACTION_AFTER_TOOLTIP       = 'beplus_advanced_swatches.after_tooltip';
	public const ACTION_SWATCH_SELECTED     = 'beplus_advanced_swatches.swatch_selected';

	/**
	 * Get template override filter name.
	 *
	 * @return string
	 */
	public static function template_paths(): string {
		return 'beplus_advanced_swatches_for_woocommerce_template_paths';
	}
}
