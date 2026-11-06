<?php
/**
 * ColorPattern — builds CSS gradients for multi-color swatches.
 *
 * A multi-color swatch stores an ordered list of hex colors plus a layout
 * slug. CSS cannot count list items, so the gradient string is generated here
 * in PHP and emitted as an inline `background-image`. The same helper is used
 * by the front-end renderer, the admin previews, and the read-only overview so
 * they always agree.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Swatches
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Swatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared multi-color layout helpers.
 */
final class ColorPattern {

	/**
	 * Layout used when nothing else is configured.
	 *
	 * @var string
	 */
	public const DEFAULT_LAYOUT = 'vertical';

	/**
	 * Minimum number of colors stored for a meaningful pattern.
	 *
	 * @var int
	 */
	public const MIN_COLORS = 2;

	/**
	 * Maximum number of colors accepted per swatch.
	 *
	 * @var int
	 */
	public const MAX_COLORS = 5;

	/**
	 * Allowed layouts keyed by slug with a translated label.
	 *
	 * @return array<string, string>
	 */
	public static function layouts(): array {
		return array(
			'vertical'   => __( 'Vertical stripes', 'beplus-advanced-swatches-for-woocommerce' ),
			'horizontal' => __( 'Horizontal stripes', 'beplus-advanced-swatches-for-woocommerce' ),
			'diagonal'   => __( 'Diagonal stripes', 'beplus-advanced-swatches-for-woocommerce' ),
			'quad'       => __( 'Quadrants (2×2)', 'beplus-advanced-swatches-for-woocommerce' ),
			'dots'       => __( 'Dots', 'beplus-advanced-swatches-for-woocommerce' ),
		);
	}

	/**
	 * Normalise a layout slug, falling back to the default.
	 *
	 * @param string $layout Raw layout slug.
	 * @return string
	 */
	public static function normalize_layout( string $layout ): string {
		$layout = sanitize_key( $layout );

		return array_key_exists( $layout, self::layouts() ) ? $layout : self::DEFAULT_LAYOUT;
	}

	/**
	 * Normalise a list of colors.
	 *
	 * Accepts an array of hex strings or a comma/space separated string (the
	 * product editor stores the list in a single text input). Invalid values
	 * are dropped, duplicate colors removed, and the list capped at MAX_COLORS.
	 *
	 * @param mixed $colors Raw colors.
	 * @return array<int, string>
	 */
	public static function normalize_colors( $colors ): array {
		if ( is_string( $colors ) ) {
			$colors = preg_split( '/[\s,]+/', $colors );
		}

		if ( ! is_array( $colors ) ) {
			return array();
		}

		$clean = array();
		foreach ( $colors as $color ) {
			if ( ! is_string( $color ) ) {
				continue;
			}

			$hex = sanitize_hex_color( trim( $color ) );
			if ( $hex ) {
				$clean[] = $hex;
			}
		}

		$clean = array_values( array_unique( $clean ) );

		return array_slice( $clean, 0, self::MAX_COLORS );
	}

	/**
	 * Build a CSS `background-image` value for a color list and layout.
	 *
	 * Returns an empty string when fewer than two colors are available; the
	 * caller then renders a solid color via `background-color`.
	 *
	 * @param array<int, string> $colors Color list.
	 * @param string             $layout Layout slug.
	 * @return string
	 */
	public static function build( array $colors, string $layout ): string {
		$colors = self::normalize_colors( $colors );
		$layout = self::normalize_layout( $layout );

		if ( count( $colors ) < 2 ) {
			return '';
		}

		switch ( $layout ) {
			case 'horizontal':
				return self::stripes( $colors, 180 );
			case 'diagonal':
				return self::stripes( $colors, 135 );
			case 'quad':
				return self::quadrants( $colors );
			case 'dots':
				return self::dots( $colors );
			case 'vertical':
			default:
				return self::stripes( $colors, 90 );
		}
	}

	/**
	 * Build a hard-stop linear gradient (equal stripes).
	 *
	 * @param array<int, string> $colors Colors.
	 * @param int                $angle  Gradient angle in degrees.
	 * @return string
	 */
	private static function stripes( array $colors, int $angle ): string {
		$count = count( $colors );
		$step  = 100 / $count;
		$stops = array();

		foreach ( $colors as $index => $color ) {
			$start = $index * $step;
			$end   = ( $count - 1 === $index ) ? 100 : ( $index + 1 ) * $step;
			$stops[] = sprintf(
				'%1$s %2$s%% %3$s%%',
				$color,
				self::format_number( $start ),
				self::format_number( $end )
			);
		}

		return sprintf( 'linear-gradient(%1$ddeg, %2$s)', $angle, implode( ', ', $stops ) );
	}

	/**
	 * Build a four-quadrant conic gradient.
	 *
	 * Missing colors are cycled so the pattern always has four slices.
	 *
	 * @param array<int, string> $colors Colors.
	 * @return string
	 */
	private static function quadrants( array $colors ): string {
		$count = count( $colors );
		$stops = array();

		for ( $index = 0; $index < 4; $index++ ) {
			$stops[] = sprintf(
				'%1$s %2$ddeg %3$ddeg',
				$colors[ $index % $count ],
				$index * 90,
				( $index + 1 ) * 90
			);
		}

		return sprintf( 'conic-gradient(from 45deg, %s)', implode( ', ', $stops ) );
	}

	/**
	 * Build a dotted pattern: the first color is the background, the rest form
	 * the dots.
	 *
	 * @param array<int, string> $colors Colors.
	 * @return string
	 */
	private static function dots( array $colors ): string {
		$base      = $colors[0];
		$dot_colors = array_slice( $colors, 1 );
		$dot_count  = count( $dot_colors );
		$positions  = array( '25% 25%', '75% 25%', '25% 75%', '75% 75%' );
		$layers     = array();

		foreach ( $positions as $index => $position ) {
			$layers[] = sprintf(
				'radial-gradient(circle at %1$s, %2$s 0 22%%, transparent 23%%)',
				$position,
				$dot_colors[ $index % $dot_count ]
			);
		}

		// Bottom layer: a solid fill so the value is self-contained even when
		// the element's background-color is overridden.
		$layers[] = sprintf( 'linear-gradient(%1$s, %1$s)', $base );

		return implode( ', ', $layers );
	}

	/**
	 * Format a percentage without trailing zeros.
	 *
	 * @param float $value Number.
	 * @return string
	 */
	private static function format_number( float $value ): string {
		$formatted = rtrim( rtrim( number_format( $value, 4, '.', '' ), '0' ), '.' );

		return '' === $formatted ? '0' : $formatted;
	}
}
