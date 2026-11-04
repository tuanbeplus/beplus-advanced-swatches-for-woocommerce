/**
 * Editor script for the Product Swatches block.
 *
 * Registers the block, a product selector, and display toggles using the
 * WordPress block editor APIs. Built with @wordpress/scripts (no JSX build
 * step required here — uses wp.element.createElement for portability).
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var Placeholder = wp.components.Placeholder;

	registerBlockType( 'beplus-advanced-swatches/product-swatches', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var inspector = el(
				InspectorControls,
				{ key: 'inspector' },
				el(
					PanelBody,
					{ title: __( 'Swatch Settings', 'beplus-advanced-swatches-for-woocommerce' ), initialOpen: true },
					el( TextControl, {
						label: __( 'Product ID', 'beplus-advanced-swatches-for-woocommerce' ),
						type: 'number',
						value: attributes.productId || '',
						onChange: function ( value ) {
							setAttributes( { productId: parseInt( value, 10 ) || 0 } );
						},
						help: __( 'Leave empty to use the current product.', 'beplus-advanced-swatches-for-woocommerce' )
					} ),
					el( ToggleControl, {
						label: __( 'Show attribute labels', 'beplus-advanced-swatches-for-woocommerce' ),
						checked: !! attributes.showLabel,
						onChange: function ( value ) {
							setAttributes( { showLabel: value } );
						}
					} ),
					el( ToggleControl, {
						label: __( 'Show tooltips', 'beplus-advanced-swatches-for-woocommerce' ),
						checked: !! attributes.showTooltip,
						onChange: function ( value ) {
							setAttributes( { showTooltip: value } );
						}
					} )
				)
			);

			var preview = el(
				Placeholder,
				{
					key: 'placeholder',
					icon: 'grid-view',
					label: __( 'Product Swatches', 'beplus-advanced-swatches-for-woocommerce' ),
					instructions: __( 'Swatches render on the frontend as a display-only preview. Variation selection happens on the product page.', 'beplus-advanced-swatches-for-woocommerce' )
				},
				el( TextControl, {
					label: __( 'Product ID', 'beplus-advanced-swatches-for-woocommerce' ),
					type: 'number',
					value: attributes.productId || '',
					onChange: function ( value ) {
						setAttributes( { productId: parseInt( value, 10 ) || 0 } );
					}
				} )
			);

			return el( 'div', blockProps, [ inspector, preview ] );
		},

		save: function () {
			// Dynamic block — rendered server-side via render.php.
			return null;
		}
	} );
} )( window.wp );
