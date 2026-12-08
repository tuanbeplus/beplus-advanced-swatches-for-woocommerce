<?php
/**
 * AttributeConfig — configure swatch type and shape per product attribute taxonomy.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Admin
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Admin;

use BeplusAdvancedSwatchesForWoocommerce\Core\AbstractModule;
use BeplusAdvancedSwatchesForWoocommerce\Core\HookManager;
use BeplusAdvancedSwatchesForWoocommerce\Swatches\ColorPattern;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AttributeConfig extends AbstractModule {

	public const OPT_ATTR_TYPE_PREFIX   = 'bpaswc_attr_type_';
	public const OPT_ATTR_SHAPE_PREFIX  = 'bpaswc_attr_shape_';
	public const OPT_ATTR_SIZE_WIDTH_PREFIX  = 'bpaswc_attr_size_width_';
	public const OPT_ATTR_SIZE_HEIGHT_PREFIX = 'bpaswc_attr_size_height_';
	public const OPT_ATTR_LOOP_PREFIX   = 'bpaswc_attr_loop_';
	public const OPT_ATTR_LAYOUT_PREFIX = 'bpaswc_attr_layout_';
	public const OPT_ATTR_GROUP_LAYOUT_PREFIX = 'bpaswc_attr_group_layout_';
	public const OPT_ATTR_GRID_COLUMNS_PREFIX = 'bpaswc_attr_grid_columns_';

	/**
	 * Allowed group layouts keyed by slug with a translated label.
	 *
	 * `inline` is the historical flex-wrap row; `grid` lines the options up in
	 * equal columns. Shared by the attribute screen and the settings page.
	 *
	 * @return array<string, string>
	 */
	public static function group_layouts(): array {
		return array(
			'inline' => __( 'Inline Row (wrap)', 'beplus-advanced-swatches-for-woocommerce' ),
			'grid'   => __( 'Grid (aligned columns)', 'beplus-advanced-swatches-for-woocommerce' ),
		);
	}

	/**
	 * Normalise a group layout slug.
	 *
	 * @param string $layout Raw layout slug.
	 * @return string
	 */
	public static function normalize_group_layout( string $layout ): string {
		$layout = sanitize_key( $layout );
		return array_key_exists( $layout, self::group_layouts() ) ? $layout : 'inline';
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_after_add_attribute_fields', array( $this, 'render_add_attribute_fields' ) );
		add_action( 'woocommerce_after_edit_attribute_fields', array( $this, 'render_edit_attribute_fields' ) );
		add_action( 'woocommerce_attribute_added', array( $this, 'save_attribute_fields' ), 10, 2 );
		add_action( 'woocommerce_attribute_updated', array( $this, 'save_attribute_fields' ), 10, 2 );
		add_action( 'woocommerce_attribute_deleted', array( $this, 'delete_attribute_options' ), 10, 3 );
	}

	/**
	 * Render fields in Add New Attribute form.
	 *
	 * @return void
	 */
	public function render_add_attribute_fields(): void {
		wp_nonce_field( 'bpaswc_save_attribute_config', 'bpaswc_attr_config_nonce' );
		?>
		<div class="form-field bpaswc-attr-field">
			<label for="bpaswc-swatch-type"><?php echo esc_html__( 'Swatch Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<select name="bpaswc_swatch_type" id="bpaswc-swatch-type">
				<option value="default"><?php echo esc_html__( 'Global Default (from Settings)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="color"><?php echo esc_html__( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="multicolor"><?php echo esc_html__( 'Multi-Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="image"><?php echo esc_html__( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="button"><?php echo esc_html__( 'Button / Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="select"><?php echo esc_html__( 'Select Dropdown', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
			</select>
			<p class="description"><?php echo esc_html__( 'Select the visual representation type for this product attribute.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>

		<div class="form-field bpaswc-attr-field bpaswc-attr-layout-field" style="display:none;">
			<label for="bpaswc-swatch-layout"><?php echo esc_html__( 'Multi-Color Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<select name="bpaswc_swatch_layout" id="bpaswc-swatch-layout">
				<?php foreach ( ColorPattern::layouts() as $layout_slug => $layout_label ) : ?>
					<option value="<?php echo esc_attr( $layout_slug ); ?>"><?php echo esc_html( $layout_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php echo esc_html__( 'Used when the swatch type is Multi-Color Swatch.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>

		<div class="form-field bpaswc-attr-field">
			<label for="bpaswc-swatch-shape"><?php echo esc_html__( 'Swatch Shape Override', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<select name="bpaswc_swatch_shape" id="bpaswc-swatch-shape">
				<option value="default"><?php echo esc_html__( 'Global Default (from Settings)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="round"><?php echo esc_html__( 'Round', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="square"><?php echo esc_html__( 'Square', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<option value="rounded"><?php echo esc_html__( 'Rounded Corner', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
			</select>
			<p class="description"><?php echo esc_html__( 'Override shape for this specific attribute.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>

		<div class="form-field bpaswc-attr-field bpaswc-attr-grouplayout-field">
			<label for="bpaswc-swatch-group-layout"><?php echo esc_html__( 'Swatch Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<select name="bpaswc_swatch_group_layout" id="bpaswc-swatch-group-layout">
				<option value="default"><?php echo esc_html__( 'Global Default (from Settings)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				<?php foreach ( self::group_layouts() as $group_layout_slug => $group_layout_label ) : ?>
					<option value="<?php echo esc_attr( $group_layout_slug ); ?>"><?php echo esc_html( $group_layout_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php echo esc_html__( 'How this attribute\'s swatches are arranged. Grid tiles fill their column, so the column count decides the tile size. Applies to the product page and the product loop.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>

		<div class="form-field bpaswc-attr-field bpaswc-attr-gridcolumns-field">
			<label for="bpaswc-swatch-grid-columns"><?php echo esc_html__( 'Grid Columns', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<input type="number" name="bpaswc_swatch_grid_columns" id="bpaswc-swatch-grid-columns" value="" min="2" max="10" step="1" class="small-text" placeholder="<?php echo esc_attr__( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
			<p class="description"><?php echo esc_html__( 'Columns per grid row (2–10). Leave empty to inherit the global value. Only used when the layout is Grid.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>

		<div class="form-field bpaswc-attr-field">
			<label><?php echo esc_html__( 'Swatch Size (Width × Height)', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			<div class="bpaswc-dimension-group">
				<input style="width: 100px;" type="number" name="bpaswc_swatch_size_width" id="bpaswc-swatch-size-width" value="" min="1" step="1" class="small-text" placeholder="<?php echo esc_attr__( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
				<span aria-hidden="true"> × </span>
				<input style="width: 100px;" type="number" name="bpaswc_swatch_size_height" id="bpaswc-swatch-size-height" value="" min="1" step="1" class="small-text" placeholder="<?php echo esc_attr__( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
				<span><?php echo esc_html__( 'px', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
			</div>
			<p class="description"><?php echo esc_html__( 'Width and height for this attribute on product pages. Leave a field empty to inherit that dimension from the global size. Values above 0 are accepted without an upper limit. The product loop has its own size (Settings → Product Loop).', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>

		<div class="form-field bpaswc-attr-field">
			<label for="bpaswc-attr-loop">
				<input type="checkbox" name="bpaswc_attr_loop" id="bpaswc-attr-loop" value="1" checked>
				<?php echo esc_html__( 'Display in the Products Loop / Archives', 'beplus-advanced-swatches-for-woocommerce' ); ?>
			</label>
			<p class="description"><?php echo esc_html__( 'Show this attribute as swatches on shop and archive product cards. Enabled by default.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render fields in Edit Attribute form.
	 *
	 * @return void
	 */
	public function render_edit_attribute_fields(): void {
		$attr_id = isset( $_GET['edit'] ) ? absint( wp_unslash( $_GET['edit'] ) ) : 0;
		if ( ! $attr_id ) {
			return;
		}

		$current_type   = get_option( self::OPT_ATTR_TYPE_PREFIX . $attr_id, 'default' );
		$current_shape  = get_option( self::OPT_ATTR_SHAPE_PREFIX . $attr_id, 'default' );
		$current_width  = absint( get_option( self::OPT_ATTR_SIZE_WIDTH_PREFIX . $attr_id, 0 ) );
		$current_height = absint( get_option( self::OPT_ATTR_SIZE_HEIGHT_PREFIX . $attr_id, 0 ) );
		$current_layout = (string) get_option( self::OPT_ATTR_LAYOUT_PREFIX . $attr_id, ColorPattern::DEFAULT_LAYOUT );
		$loop_visible  = 'no' !== get_option( self::OPT_ATTR_LOOP_PREFIX . $attr_id, 'yes' );
		$current_group_layout  = (string) get_option( self::OPT_ATTR_GROUP_LAYOUT_PREFIX . $attr_id, 'default' );
		$current_grid_columns  = absint( get_option( self::OPT_ATTR_GRID_COLUMNS_PREFIX . $attr_id, 0 ) );

		wp_nonce_field( 'bpaswc_save_attribute_config', 'bpaswc_attr_config_nonce' );
		?>
		<tr class="form-field bpaswc-attr-field">
			<th scope="row">
				<label for="bpaswc-swatch-type"><?php echo esc_html__( 'Swatch Type', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<select name="bpaswc_swatch_type" id="bpaswc-swatch-type">
					<option value="default" <?php selected( 'default', $current_type ); ?>><?php echo esc_html__( 'Global Default (from Settings)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="color" <?php selected( 'color', $current_type ); ?>><?php echo esc_html__( 'Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="multicolor" <?php selected( 'multicolor', $current_type ); ?>><?php echo esc_html__( 'Multi-Color Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="image" <?php selected( 'image', $current_type ); ?>><?php echo esc_html__( 'Image Swatch', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="button" <?php selected( 'button', $current_type ); ?>><?php echo esc_html__( 'Button / Label', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="select" <?php selected( 'select', $current_type ); ?>><?php echo esc_html__( 'Select Dropdown', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				</select>
				<p class="description"><?php echo esc_html__( 'Choose how variations for this attribute are rendered.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>

		<tr class="form-field bpaswc-attr-field">
			<th scope="row">
				<label for="bpaswc-swatch-shape"><?php echo esc_html__( 'Swatch Shape Override', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<select name="bpaswc_swatch_shape" id="bpaswc-swatch-shape">
					<option value="default" <?php selected( 'default', $current_shape ); ?>><?php echo esc_html__( 'Global Default (from Settings)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="round" <?php selected( 'round', $current_shape ); ?>><?php echo esc_html__( 'Round', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="square" <?php selected( 'square', $current_shape ); ?>><?php echo esc_html__( 'Square', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<option value="rounded" <?php selected( 'rounded', $current_shape ); ?>><?php echo esc_html__( 'Rounded Corner', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
				</select>
				<p class="description"><?php echo esc_html__( 'Override shape for this specific attribute.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>

		<tr class="form-field bpaswc-attr-field bpaswc-attr-grouplayout-field">
			<th scope="row">
				<label for="bpaswc-swatch-group-layout"><?php echo esc_html__( 'Swatch Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<select name="bpaswc_swatch_group_layout" id="bpaswc-swatch-group-layout">
					<option value="default" <?php selected( 'default', $current_group_layout ); ?>><?php echo esc_html__( 'Global Default (from Settings)', 'beplus-advanced-swatches-for-woocommerce' ); ?></option>
					<?php foreach ( self::group_layouts() as $group_layout_slug => $group_layout_label ) : ?>
						<option value="<?php echo esc_attr( $group_layout_slug ); ?>" <?php selected( $group_layout_slug, $current_group_layout ); ?>><?php echo esc_html( $group_layout_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php echo esc_html__( 'How this attribute\'s swatches are arranged. Grid tiles fill their column, so the column count decides the tile size. Applies to the product page and the product loop.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>

		<tr class="form-field bpaswc-attr-field bpaswc-attr-gridcolumns-field">
			<th scope="row">
				<label for="bpaswc-swatch-grid-columns"><?php echo esc_html__( 'Grid Columns', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<input type="number" name="bpaswc_swatch_grid_columns" id="bpaswc-swatch-grid-columns" value="<?php echo esc_attr( $current_grid_columns > 0 ? (string) $current_grid_columns : '' ); ?>" min="2" max="10" step="1" class="small-text" placeholder="<?php echo esc_attr__( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
				<p class="description"><?php echo esc_html__( 'Columns per grid row (2–10). Leave empty to inherit the global value. Only used when the layout is Grid.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>

		<tr class="form-field bpaswc-attr-field">
			<th scope="row">
				<label><?php echo esc_html__( 'Swatch Size (Width × Height)', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<div class="bpaswc-dimension-group">
					<input style="width: 188px;" type="number" name="bpaswc_swatch_size_width" id="bpaswc-swatch-size-width" value="<?php echo esc_attr( $current_width > 0 ? (string) $current_width : '' ); ?>" min="1" step="1" class="small-text" placeholder="<?php echo esc_attr__( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
					<span aria-hidden="true"> × </span>
					<input style="width: 188px;" type="number" name="bpaswc_swatch_size_height" id="bpaswc-swatch-size-height" value="<?php echo esc_attr( $current_height > 0 ? (string) $current_height : '' ); ?>" min="1" step="1" class="small-text" placeholder="<?php echo esc_attr__( 'Inherit', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
					<span><?php echo esc_html__( 'px', 'beplus-advanced-swatches-for-woocommerce' ); ?></span>
				</div>
				<p class="description"><?php echo esc_html__( 'Width and height for this attribute on product pages. Leave a field empty to inherit that dimension from the global size. Values above 0 are accepted without an upper limit. The product loop has its own size (Settings → Product Loop).', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>

		<tr class="form-field bpaswc-attr-field bpaswc-attr-layout-field" style="<?php echo 'multicolor' === $current_type ? '' : 'display:none;'; ?>">
			<th scope="row">
				<label for="bpaswc-swatch-layout"><?php echo esc_html__( 'Multi-Color Layout', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<select name="bpaswc_swatch_layout" id="bpaswc-swatch-layout">
					<?php foreach ( ColorPattern::layouts() as $layout_slug => $layout_label ) : ?>
						<option value="<?php echo esc_attr( $layout_slug ); ?>" <?php selected( $layout_slug, $current_layout ); ?>><?php echo esc_html( $layout_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php echo esc_html__( 'Used when the swatch type is Multi-Color Swatch.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>

		<tr class="form-field bpaswc-attr-field">
			<th scope="row">
				<label for="bpaswc-attr-loop"><?php echo esc_html__( 'Product Loop', 'beplus-advanced-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<label for="bpaswc-attr-loop">
					<input type="checkbox" name="bpaswc_attr_loop" id="bpaswc-attr-loop" value="1" <?php checked( $loop_visible ); ?>>
					<?php echo esc_html__( 'Display this attribute in the product loop', 'beplus-advanced-swatches-for-woocommerce' ); ?>
				</label>
				<p class="description"><?php echo esc_html__( 'Show this attribute as swatches on shop and archive product cards. Enabled by default.', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save custom fields on attribute add or update.
	 *
	 * @param int                  $attr_id Attribute ID.
	 * @param array<string, mixed> $data Attribute data.
	 * @return void
	 */
	public function save_attribute_fields( int $attr_id, array $data ): void {
		if ( ! isset( $_POST['bpaswc_attr_config_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpaswc_attr_config_nonce'] ) ), 'bpaswc_save_attribute_config' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$valid_types = array( 'default', 'color', 'multicolor', 'image', 'button', 'select' );
		$type        = isset( $_POST['bpaswc_swatch_type'] ) ? sanitize_text_field( wp_unslash( $_POST['bpaswc_swatch_type'] ) ) : '';
		if ( in_array( $type, $valid_types, true ) ) {
			update_option( self::OPT_ATTR_TYPE_PREFIX . $attr_id, $type );
		}

		$valid_shapes = array( 'default', 'round', 'square', 'rounded' );
		$shape        = isset( $_POST['bpaswc_swatch_shape'] ) ? sanitize_text_field( wp_unslash( $_POST['bpaswc_swatch_shape'] ) ) : '';
		if ( in_array( $shape, $valid_shapes, true ) ) {
			update_option( self::OPT_ATTR_SHAPE_PREFIX . $attr_id, $shape );
		}

		$layout = isset( $_POST['bpaswc_swatch_layout'] ) ? sanitize_key( wp_unslash( $_POST['bpaswc_swatch_layout'] ) ) : '';
		if ( array_key_exists( $layout, ColorPattern::layouts() ) ) {
			update_option( self::OPT_ATTR_LAYOUT_PREFIX . $attr_id, $layout );
		}

		// Swatch size override (0/empty = inherit that dimension from the global size).
		$size_width  = isset( $_POST['bpaswc_swatch_size_width'] ) ? absint( wp_unslash( $_POST['bpaswc_swatch_size_width'] ) ) : 0;
		$size_height = isset( $_POST['bpaswc_swatch_size_height'] ) ? absint( wp_unslash( $_POST['bpaswc_swatch_size_height'] ) ) : 0;

		if ( $size_width >= 1 ) {
			update_option( self::OPT_ATTR_SIZE_WIDTH_PREFIX . $attr_id, $size_width );
		} else {
			delete_option( self::OPT_ATTR_SIZE_WIDTH_PREFIX . $attr_id );
		}

		if ( $size_height >= 1 ) {
			update_option( self::OPT_ATTR_SIZE_HEIGHT_PREFIX . $attr_id, $size_height );
		} else {
			delete_option( self::OPT_ATTR_SIZE_HEIGHT_PREFIX . $attr_id );
		}

		// Group layout override ('default' inherits the global `group_layout`).
		$valid_group_layouts = array( 'default', 'inline', 'grid' );
		$group_layout        = isset( $_POST['bpaswc_swatch_group_layout'] ) ? sanitize_key( wp_unslash( $_POST['bpaswc_swatch_group_layout'] ) ) : 'default';
		update_option( self::OPT_ATTR_GROUP_LAYOUT_PREFIX . $attr_id, in_array( $group_layout, $valid_group_layouts, true ) ? $group_layout : 'default' );

		// Grid columns override (0/empty = inherit the global `grid_columns`).
		$grid_columns = isset( $_POST['bpaswc_swatch_grid_columns'] ) ? absint( wp_unslash( $_POST['bpaswc_swatch_grid_columns'] ) ) : 0;
		if ( $grid_columns >= 2 ) {
			update_option( self::OPT_ATTR_GRID_COLUMNS_PREFIX . $attr_id, min( 10, $grid_columns ) );
		} else {
			delete_option( self::OPT_ATTR_GRID_COLUMNS_PREFIX . $attr_id );
		}

		// Loop visibility: checked = "yes", unchecked = "no" (default "yes").
		$loop_visible = isset( $_POST['bpaswc_attr_loop'] ) ? 'yes' : 'no';
		update_option( self::OPT_ATTR_LOOP_PREFIX . $attr_id, $loop_visible );
	}

	/**
	 * Clean up options when attribute is deleted.
	 *
	 * @param int    $attr_id Attribute ID.
	 * @param string $name Attribute name.
	 * @param string $taxonomy Taxonomy name.
	 * @return void
	 */
	public function delete_attribute_options( int $attr_id, string $name, string $taxonomy ): void {
		delete_option( self::OPT_ATTR_TYPE_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_SHAPE_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_SIZE_WIDTH_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_SIZE_HEIGHT_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_LOOP_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_LAYOUT_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_GROUP_LAYOUT_PREFIX . $attr_id );
		delete_option( self::OPT_ATTR_GRID_COLUMNS_PREFIX . $attr_id );
	}

	/**
	 * Whether an attribute taxonomy should show swatches in the product loop.
	 *
	 * Defaults to true (shown) when the attribute has no explicit setting, so
	 * existing attributes keep displaying in loops until an admin opts out.
	 * Custom (non-taxonomy) attributes always return true.
	 *
	 * @param string $taxonomy Full taxonomy name (e.g. 'pa_color').
	 * @return bool
	 */
	public static function is_loop_visible_for_taxonomy( string $taxonomy ): bool {
		$visible = true;

		$clean_name = str_replace( 'pa_', '', $taxonomy );
		$attr_id    = ( '' !== $clean_name && function_exists( 'wc_attribute_taxonomy_id_by_name' ) )
			? (int) wc_attribute_taxonomy_id_by_name( $clean_name )
			: 0;

		if ( $attr_id > 0 ) {
			$visible = 'no' !== get_option( self::OPT_ATTR_LOOP_PREFIX . $attr_id, 'yes' );
		}

		/**
		 * Filter whether an attribute is shown in the product loop.
		 *
		 * @param bool   $visible  Whether the attribute is visible in loops.
		 * @param string $taxonomy Taxonomy name (or '' for custom attributes).
		 */
		return (bool) apply_filters( HookManager::FILTER_ATTR_LOOP_VISIBLE, $visible, $taxonomy );
	}

	/**
	 * Resolve the attribute ID for a taxonomy name, memoised per request.
	 *
	 * `wc_attribute_taxonomy_id_by_name()` issues a DB query, and the group
	 * layout / grid column getters below run once per group per product — which
	 * is once per card on a shop page. Cache the lookup so a loop page with many
	 * products sharing a taxonomy does not repeat it (same spirit as M7).
	 *
	 * @param string $taxonomy Full taxonomy name (e.g. 'pa_color'), or '' for custom attributes.
	 * @return int Attribute ID (0 when the taxonomy is unknown or custom).
	 */
	private static function resolve_attribute_id( string $taxonomy ): int {
		static $cache = array();

		if ( '' === $taxonomy || ! function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
			return 0;
		}

		if ( ! array_key_exists( $taxonomy, $cache ) ) {
			$cache[ $taxonomy ] = (int) wc_attribute_taxonomy_id_by_name( str_replace( 'pa_', '', $taxonomy ) );
		}

		return $cache[ $taxonomy ];
	}

	/**
	 * Get configured swatch type for a taxonomy (e.g. 'pa_color').
	 *
	 * @param string $taxonomy Full taxonomy name (with or without 'pa_').
	 * @return string Swatch type.
	 */
	public static function get_swatch_type_for_taxonomy( string $taxonomy ): string {
		$clean_name = str_replace( 'pa_', '', $taxonomy );
		$attr_id    = wc_attribute_taxonomy_id_by_name( $clean_name );

		if ( $attr_id > 0 ) {
			$type = get_option( self::OPT_ATTR_TYPE_PREFIX . $attr_id, 'default' );
			if ( 'default' !== $type && ! empty( $type ) ) {
				return $type;
			}
		}

		// Fallback to global setting.
		$default_type = beplus_advanced_swatches_for_woocommerce_get_setting( 'swatch_default_type', 'select' );
		return $default_type;
	}

	/**
	 * Get configured swatch shape for a taxonomy (e.g. 'pa_color').
	 *
	 * @param string $taxonomy Full taxonomy name.
	 * @return string Swatch shape (round|square|rounded).
	 */
	public static function get_swatch_shape_for_taxonomy( string $taxonomy ): string {
		$clean_name = str_replace( 'pa_', '', $taxonomy );
		$attr_id    = wc_attribute_taxonomy_id_by_name( $clean_name );

		if ( $attr_id > 0 ) {
			$shape = get_option( self::OPT_ATTR_SHAPE_PREFIX . $attr_id, 'default' );
			if ( 'default' !== $shape && ! empty( $shape ) ) {
				return $shape;
			}
		}

		// Fallback to global setting.
		return beplus_advanced_swatches_for_woocommerce_get_swatch_shape();
	}

	/**
	 * Get the swatch size override for a taxonomy.
	 *
	 * Each dimension is independent: 0 means "inherit the global size".
	 *
	 * @param string $taxonomy Full taxonomy name (e.g. 'pa_color').
	 * @return array{width:int, height:int}
	 */
	public static function get_swatch_size_for_taxonomy( string $taxonomy ): array {
		$size = array(
			'width'  => 0,
			'height' => 0,
		);

		$clean_name = str_replace( 'pa_', '', $taxonomy );
		$attr_id    = ( '' !== $clean_name && function_exists( 'wc_attribute_taxonomy_id_by_name' ) )
			? (int) wc_attribute_taxonomy_id_by_name( $clean_name )
			: 0;

		if ( $attr_id <= 0 ) {
			return $size;
		}

		$size['width']  = absint( get_option( self::OPT_ATTR_SIZE_WIDTH_PREFIX . $attr_id, 0 ) );
		$size['height'] = absint( get_option( self::OPT_ATTR_SIZE_HEIGHT_PREFIX . $attr_id, 0 ) );

		return $size;
	}

	/**
	 * Get the multi-color layout for a taxonomy.
	 *
	 * The attribute-level option wins, then the global `multicolor_layout`
	 * setting, then the default layout.
	 *
	 * @param string $taxonomy Full taxonomy name (e.g. 'pa_color').
	 * @return string Layout slug.
	 */
	public static function get_multicolor_layout_for_taxonomy( string $taxonomy ): string {
		$clean_name = str_replace( 'pa_', '', $taxonomy );
		$attr_id    = ( '' !== $clean_name && function_exists( 'wc_attribute_taxonomy_id_by_name' ) )
			? (int) wc_attribute_taxonomy_id_by_name( $clean_name )
			: 0;

		if ( $attr_id > 0 ) {
			$layout = (string) get_option( self::OPT_ATTR_LAYOUT_PREFIX . $attr_id, '' );
			if ( '' !== $layout ) {
				return ColorPattern::normalize_layout( $layout );
			}
		}

		return ColorPattern::normalize_layout(
			(string) beplus_advanced_swatches_for_woocommerce_get_setting( 'multicolor_layout', ColorPattern::DEFAULT_LAYOUT )
		);
	}

	/**
	 * Get the group layout for a taxonomy.
	 *
	 * The attribute-level option wins when it is not `default`, then the global
	 * `group_layout` setting, then `inline` (the historical flex-wrap row).
	 *
	 * @param string $taxonomy Full taxonomy name (e.g. 'pa_color').
	 * @return string Layout slug (inline|grid).
	 */
	public static function get_group_layout_for_taxonomy( string $taxonomy ): string {
		$attr_id = self::resolve_attribute_id( $taxonomy );

		if ( $attr_id > 0 ) {
			$layout = (string) get_option( self::OPT_ATTR_GROUP_LAYOUT_PREFIX . $attr_id, 'default' );
			if ( 'default' !== $layout && '' !== $layout ) {
				return self::normalize_group_layout( $layout );
			}
		}

		return self::normalize_group_layout(
			(string) beplus_advanced_swatches_for_woocommerce_get_setting( 'group_layout', 'inline' )
		);
	}

	/**
	 * Get the grid column count for a taxonomy.
	 *
	 * The attribute-level option wins when it is set, then the global
	 * `grid_columns` setting, then 4. Always clamped to 2–10.
	 *
	 * @param string $taxonomy Full taxonomy name (e.g. 'pa_color').
	 * @return int Column count.
	 */
	public static function get_grid_columns_for_taxonomy( string $taxonomy ): int {
		$attr_id = self::resolve_attribute_id( $taxonomy );

		$columns = 0;

		if ( $attr_id > 0 ) {
			$columns = absint( get_option( self::OPT_ATTR_GRID_COLUMNS_PREFIX . $attr_id, 0 ) );
		}

		if ( $columns < 2 ) {
			$columns = absint( beplus_advanced_swatches_for_woocommerce_get_setting( 'grid_columns', 4 ) );
		}

		return min( 10, max( 2, $columns ) );
	}
}
