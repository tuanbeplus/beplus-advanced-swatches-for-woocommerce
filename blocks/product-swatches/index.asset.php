<?php
/**
 * WordPress dependency manifest for the Product Swatches block editor script.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bpaswc_index = __DIR__ . '/index.js';

return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-block-editor',
		'wp-components',
		'wp-element',
		'wp-i18n',
	),
	'version'      => file_exists( $bpaswc_index ) ? (string) filemtime( $bpaswc_index ) : '1.0.0',
);
