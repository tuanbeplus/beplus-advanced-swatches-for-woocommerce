<?php
/**
 * DocumentsTab — static documentation tab for the plugin settings page.
 *
 * All content is English and self-contained. YouTube video placeholders use
 * the data-bpaswc-yt attribute; swap the value for a real video ID to embed.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 * @subpackage Settings
 */

namespace BeplusAdvancedSwatchesForWoocommerce\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the full Documentation tab HTML.
 */
class DocumentsTab {

	/**
	 * Sections that appear in the TOC and as anchored headings.
	 *
	 * @return array<int, array{id: string, label: string, icon: string}>
	 */
	/**
	 * Top-level sections with their L2 accordion children for the TOC.
	 *
	 * Each child entry has:
	 *   id    — matches the $content_key passed to accordion(), used as the
	 *           button's id attribute (prefixed with "bpaswc-acc-btn-").
	 *   label — text shown in the TOC.
	 *
	 * @return array<int, array{id:string, label:string, icon:string, children:array<int,array{id:string,label:string}>}>
	 */
	private static function sections(): array {
		return array(
			array(
				'id'       => 'getting-started',
				'label'    => 'Getting Started',
				'icon'     => 'welcome-learn-more',
				'children' => array(
					array( 'id' => 'gs-requirements', 'label' => 'Requirements' ),
					array( 'id' => 'gs-install',      'label' => 'Installation' ),
					array( 'id' => 'gs-quickstart',   'label' => 'Quick Setup' ),
				),
			),
			array(
				'id'       => 'swatch-types',
				'label'    => 'Swatch Types',
				'icon'     => 'color-picker',
				'children' => array(
					array( 'id' => 'st-color',      'label' => 'Color Swatch' ),
					array( 'id' => 'st-multicolor', 'label' => 'Multi-Color Swatch' ),
					array( 'id' => 'st-image',      'label' => 'Image Swatch' ),
					array( 'id' => 'st-button',     'label' => 'Button / Label' ),
					array( 'id' => 'st-select',     'label' => 'Select Dropdown' ),
				),
			),
			array(
				'id'       => 'settings-guide',
				'label'    => 'Settings Guide',
				'icon'     => 'admin-generic',
				'children' => array(
					array( 'id' => 'sg-general', 'label' => 'General Tab' ),
					array( 'id' => 'sg-single',  'label' => 'Single Product Tab' ),
					array( 'id' => 'sg-loop',    'label' => 'Product Loop Tab' ),
					array( 'id' => 'sg-styling', 'label' => 'Styling Tab' ),
					array( 'id' => 'sg-tools',   'label' => 'Tools Tab' ),
				),
			),
			array(
				'id'       => 'per-attribute',
				'label'    => 'Per-Attribute & Per-Product',
				'icon'     => 'tag',
				'children' => array(
					array( 'id' => 'pa-taxonomy', 'label' => 'Attribute Settings' ),
					array( 'id' => 'pa-terms',    'label' => 'Term-Level Data' ),
					array( 'id' => 'pa-product',  'label' => 'Per-Product Overrides' ),
				),
			),
			array(
				'id'       => 'hooks-filters',
				'label'    => 'Hooks & Filters',
				'icon'     => 'editor-code',
				'children' => array(
					array( 'id' => 'hf-ext',    'label' => 'Extension Filters' ),
					array( 'id' => 'hf-render', 'label' => 'Render Filters' ),
					array( 'id' => 'hf-actions', 'label' => 'Action Hooks' ),
					array( 'id' => 'hf-assets', 'label' => 'Asset Load Filters' ),
				),
			),
			array(
				'id'       => 'template-override',
				'label'    => 'Template Override',
				'icon'     => 'layout',
				'children' => array(
					array( 'id' => 'to-how',     'label' => 'How It Works' ),
					array( 'id' => 'to-files',   'label' => 'File Reference' ),
					array( 'id' => 'to-example', 'label' => 'Example' ),
				),
			),
			array(
				'id'       => 'faq',
				'label'    => 'FAQ & Troubleshooting',
				'icon'     => 'sos',
				'children' => array(
					array( 'id' => 'faq-0', 'label' => 'Swatches not showing?' ),
					array( 'id' => 'faq-1', 'label' => 'Not in shop/archive?' ),
					array( 'id' => 'faq-2', 'label' => 'Click not updating price?' ),
					array( 'id' => 'faq-3', 'label' => 'Crossed out / dimmed?' ),
					array( 'id' => 'faq-4', 'label' => 'Gallery images missing?' ),
					array( 'id' => 'faq-5', 'label' => 'Styles not applying?' ),
					array( 'id' => 'faq-6', 'label' => 'Shortcode outside product?' ),
					array( 'id' => 'faq-7', 'label' => 'Add to block template?' ),
				),
			),
		);
	}

	/**
	 * Render the full tab.
	 *
	 * @return void
	 */
	public static function render(): void {
		$sections = self::sections();
		?>
		<div class="bpaswc-docs" id="bpaswc-docs-root">

			<!-- ── TOC sidebar ──────────────────────────────────────── -->
			<nav class="bpaswc-docs__toc" aria-label="<?php esc_attr_e( 'Documentation sections', 'beplus-advanced-swatches-for-woocommerce' ); ?>">
				<p class="bpaswc-docs__toc-title"><?php esc_html_e( 'On this page', 'beplus-advanced-swatches-for-woocommerce' ); ?></p>
				<ol class="bpaswc-docs__toc-list">
					<?php foreach ( $sections as $i => $s ) : ?>
					<li class="bpaswc-docs__toc-item">
						<a href="#bpaswc-doc-<?php echo esc_attr( $s['id'] ); ?>"
							class="bpaswc-docs__toc-link bpaswc-docs__toc-link--l1"
							data-bpaswc-toc="<?php echo esc_attr( $s['id'] ); ?>">
							<span class="bpaswc-docs__toc-num"><?php echo esc_html( $i + 1 ); ?></span>
							<?php echo esc_html( $s['label'] ); ?>
						</a>
						<?php if ( ! empty( $s['children'] ) ) : ?>
						<ol class="bpaswc-docs__toc-children">
							<?php foreach ( $s['children'] as $child ) : ?>
							<li>
								<a href="#bpaswc-acc-btn-<?php echo esc_attr( $child['id'] ); ?>"
									class="bpaswc-docs__toc-link bpaswc-docs__toc-link--l2"
									data-bpaswc-toc-child="<?php echo esc_attr( $child['id'] ); ?>"
									data-bpaswc-toc-parent="<?php echo esc_attr( $s['id'] ); ?>">
									<?php echo esc_html( $child['label'] ); ?>
								</a>
							</li>
							<?php endforeach; ?>
						</ol>
						<?php endif; ?>
					</li>
					<?php endforeach; ?>
				</ol>
			</nav>

			<!-- ── Main content ──────────────────────────────────────── -->
			<div class="bpaswc-docs__content">

				<?php self::render_getting_started(); ?>
				<?php self::render_swatch_types(); ?>
				<?php self::render_settings_guide(); ?>
				<?php self::render_per_attribute(); ?>
				<?php self::render_hooks_filters(); ?>
				<?php self::render_template_override(); ?>
				<?php self::render_faq(); ?>

			</div><!-- /.bpaswc-docs__content -->
		</div><!-- /.bpaswc-docs -->
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Helpers                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Open a documentation section.
	 *
	 * @param string $id    Section id (matches TOC anchor).
	 * @param string $title Section heading.
	 * @param string $icon  Dashicon class (without 'dashicons-').
	 * @param string $intro Optional intro paragraph.
	 * @return void
	 */
	private static function section_open( string $id, string $title, string $icon, string $intro = '' ): void {
		?>
		<section class="bpaswc-docs__section" id="bpaswc-doc-<?php echo esc_attr( $id ); ?>">
			<div class="bpaswc-docs__section-header">
				<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
				<h2 class="bpaswc-docs__section-title"><?php echo esc_html( $title ); ?></h2>
			</div>
			<?php if ( '' !== $intro ) : ?>
			<p class="bpaswc-docs__intro"><?php echo wp_kses_post( $intro ); ?></p>
			<?php endif; ?>
		<?php
	}

	/** Close a documentation section. */
	private static function section_close(): void {
		echo '</section>';
	}

	/**
	 * Render a single accordion item.
	 *
	 * @param string $title       Button label.
	 * @param string $content_key Unique key for the body id.
	 * @param callable $body      Callable that outputs the body HTML.
	 * @param bool   $open        Whether to start expanded.
	 * @return void
	 */
	private static function accordion( string $title, string $content_key, callable $body, bool $open = false ): void {
		$body_id   = 'bpaswc-acc-' . sanitize_html_class( $content_key );
		$btn_id    = 'bpaswc-acc-btn-' . sanitize_html_class( $content_key );
		$expanded  = $open ? 'true' : 'false';
		?>
		<div class="bpaswc-docs__accordion<?php echo $open ? ' is-open' : ''; ?>"
			data-bpaswc-acc="<?php echo esc_attr( $content_key ); ?>">
			<button type="button"
				id="<?php echo esc_attr( $btn_id ); ?>"
				class="bpaswc-docs__acc-header"
				aria-expanded="<?php echo esc_attr( $expanded ); ?>"
				aria-controls="<?php echo esc_attr( $body_id ); ?>">
				<span class="bpaswc-docs__acc-title"><?php echo esc_html( $title ); ?></span>
				<span class="bpaswc-docs__acc-chevron" aria-hidden="true"></span>
			</button>
			<div class="bpaswc-docs__acc-body" id="<?php echo esc_attr( $body_id ); ?>"<?php echo $open ? '' : ' hidden'; ?>>
				<div class="bpaswc-docs__acc-inner">
					<?php $body(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a YouTube embed placeholder.
	 *
	 * Replace the $video_id value with a real YouTube video ID (the 11-char
	 * string after ?v= in the URL) to activate the embed.
	 *
	 * @param string $video_id  YouTube video ID, or '' to show the placeholder.
	 * @param string $title     Accessible title / caption shown below the embed.
	 * @return void
	 */
	private static function youtube( string $video_id, string $title ): void {
		?>
		<div class="bpaswc-docs__video-wrap">
			<?php if ( '' !== $video_id ) : ?>
				<div class="bpaswc-docs__video-frame">
					<iframe
						src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $video_id ); ?>?rel=0&modestbranding=1"
						title="<?php echo esc_attr( $title ); ?>"
						allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
						allowfullscreen
						loading="lazy">
					</iframe>
				</div>
			<?php else : ?>
				<div class="bpaswc-docs__video-placeholder" aria-label="<?php echo esc_attr( $title ); ?>">
					<span class="dashicons dashicons-video-alt3" aria-hidden="true"></span>
					<span class="bpaswc-docs__video-placeholder-text">
						<?php
						printf(
							/* translators: %s: video title */
							esc_html__( 'Video coming soon — %s', 'beplus-advanced-swatches-for-woocommerce' ),
							'<strong>' . esc_html( $title ) . '</strong>'
						);
						?>
					</span>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $title ) : ?>
				<p class="bpaswc-docs__video-caption"><?php echo esc_html( $title ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Section 1 — Getting Started                                        */
	/* ------------------------------------------------------------------ */

	private static function render_getting_started(): void {
		self::section_open(
			'getting-started',
			'Getting Started',
			'welcome-learn-more',
			'Everything you need to go from a fresh install to working swatches in under five minutes.'
		);

		self::accordion( 'Requirements', 'gs-requirements', function () {
			?>
			<ul>
				<li><strong>WordPress</strong> 6.5 or higher</li>
				<li><strong>WooCommerce</strong> — active and up to date (7.x+)</li>
				<li><strong>PHP</strong> 7.4 or higher</li>
				<li>At least one <strong>variable product</strong> with attributes and variations</li>
			</ul>
			<p>The plugin declares <code>Requires Plugins: woocommerce</code>, so WordPress will warn you if WooCommerce is missing before activation.</p>
			<?php
		}, true );

		self::accordion( 'Installation', 'gs-install', function () {
			?>
			<ol>
				<li>In your WordPress dashboard go to <strong>Plugins → Add New → Upload Plugin</strong>.</li>
				<li>Choose the <code>.zip</code> file and click <strong>Install Now</strong>, then <strong>Activate</strong>.</li>
				<li>Navigate to <strong>WooCommerce → Swatches Settings</strong> — the plugin is ready.</li>
			</ol>
			<p>No database migration is needed. Default settings are written to the option table on first activation.</p>
			<?php
		} );

		self::accordion( 'Quick Setup (5-step guide)', 'gs-quickstart', function () {
			?>
			<ol>
				<li>Go to <strong>WooCommerce → Attributes</strong> and open (or create) an attribute such as <em>Color</em>.</li>
				<li>Set <strong>Swatch Type</strong> to <em>Color Swatch</em> and save.</li>
				<li>Click <strong>Configure terms</strong>, open each term (e.g. <em>Red</em>) and set its hex color.</li>
				<li>Assign the attribute to a variable product and create variations.</li>
				<li>Visit the product page on the front end — dropdowns are now replaced with color swatches.</li>
			</ol>
			<?php
			self::youtube( '', 'Quick setup in 5 steps' );
		} );

		self::section_close();
	}

	/* ------------------------------------------------------------------ */
	/*  Section 2 — Swatch Types                                           */
	/* ------------------------------------------------------------------ */

	private static function render_swatch_types(): void {
		self::section_open(
			'swatch-types',
			'Swatch Types',
			'color-picker',
			'Five built-in types cover every common variation presentation. You can mix types freely across different attributes.'
		);

		self::accordion( 'Color Swatch', 'st-color', function () {
			?>
			<p>Renders a solid-color circle or square. The color is stored as a hex value per term (e.g. <code>#E53935</code>).</p>
			<ul>
				<li><strong>Where to set it:</strong> WooCommerce → Attributes → <em>your attribute</em> → Swatch Type = <em>Color Swatch</em>.</li>
				<li><strong>Per-term color:</strong> WooCommerce → Attributes → Configure terms → edit a term → <em>Swatch Color</em>.</li>
				<li><strong>Shape:</strong> controlled globally (Settings → General → Swatch Shape) or per-attribute.</li>
			</ul>
			<?php
			self::youtube( '', 'Setting up Color swatches' );
		} );

		self::accordion( 'Multi-Color Swatch', 'st-multicolor', function () {
			?>
			<p>Displays a gradient or split of 2–5 hex colors on a single swatch — ideal for multi-tone or patterned products.</p>
			<ul>
				<li><strong>Where to set it:</strong> Attribute → Swatch Type = <em>Multi-Color Swatch</em>.</li>
				<li><strong>Per-term colors:</strong> add 2–5 colors in the <em>Swatch Colors</em> repeater on the term edit screen.</li>
				<li><strong>Layout:</strong> choose between <em>Vertical split</em>, <em>Horizontal split</em>, or <em>Diagonal</em> globally or per-attribute.</li>
			</ul>
			<?php
			self::youtube( '', 'Multi-color swatch demo' );
		} );

		self::accordion( 'Image Swatch', 'st-image', function () {
			?>
			<p>Shows a product image thumbnail on each swatch. Good for fabric textures, patterns, or product photos.</p>
			<ul>
				<li><strong>Where to set it:</strong> Attribute → Swatch Type = <em>Image Swatch</em>.</li>
				<li><strong>Per-term image:</strong> upload via the <em>Swatch Image</em> field on the term edit screen.</li>
				<li><strong>Fallback:</strong> if no term image is set, the plugin automatically uses the matching variation's image.</li>
			</ul>
			<?php
			self::youtube( '', 'Image swatch setup' );
		} );

		self::accordion( 'Button / Label Swatch', 'st-button', function () {
			?>
			<p>A plain text button that displays the variation option name. Works for sizes, editions, or any text-based attribute.</p>
			<ul>
				<li><strong>Where to set it:</strong> Attribute → Swatch Type = <em>Button / Label</em>.</li>
				<li>The option name is used as the label automatically — no term data required.</li>
				<li><strong>Custom label:</strong> product data → <em>Swatches</em> → open the attribute card and type into the <em>Swatch Label</em> column (empty = option name). Useful to show <em>S / M / L</em> instead of <em>38 / 40 / 42</em>.</li>
				<li><strong>Width:</strong> buttons size to their content; the global <em>Swatch Height</em> controls minimum height.</li>
			</ul>
			<?php
		} );

		self::accordion( 'Select Dropdown', 'st-select', function () {
			?>
			<p>An enhanced <code>&lt;select&gt;</code> element — the same as WooCommerce's default, but styled with the plugin's design system and synced with the swatch JS.</p>
			<ul>
				<li>Use this type when a text list is preferred over visual swatches.</li>
				<li>In the product loop, select-type attributes are automatically rendered as compact buttons (a dropdown is unusable in a product card).</li>
				<li><strong>Custom option text:</strong> the <em>Swatch Label</em> field on the term screen sets a site-wide label, and the <em>Swatch Label</em> column in product data → <em>Swatches</em> overrides it for one product. Empty means "use the option name".</li>
				<li>Set globally via <strong>Settings → General → Default Swatch Type</strong> or per-attribute.</li>
			</ul>
			<?php
		} );

		self::section_close();
	}

	/* ------------------------------------------------------------------ */
	/*  Section 3 — Settings Guide                                         */
	/* ------------------------------------------------------------------ */

	private static function render_settings_guide(): void {
		self::section_open(
			'settings-guide',
			'Settings Guide',
			'admin-generic',
			'A field-by-field reference for every option in the plugin settings page.'
		);

		self::accordion( 'General Tab', 'sg-general', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Setting</th><th>Description</th></tr></thead>
				<tbody>
					<tr><td><strong>Default Swatch Type</strong></td><td>The fallback type used when an attribute has no explicit type set.</td></tr>
					<tr><td><strong>Multi-Color Layout</strong></td><td>Default split direction for Multi-Color swatches: Vertical, Horizontal, or Diagonal.</td></tr>
					<tr><td><strong>Swatch Size</strong></td><td>Width × height in pixels for the single product page. Any value above 0 is accepted; an attribute or a product can override each dimension.</td></tr>
					<tr><td><strong>Swatch Shape</strong></td><td>Round, Square, or Rounded Corner. Per-attribute overrides are available.</td></tr>
					<tr><td><strong>Border Radius</strong></td><td>Corner radius when shape is <em>Rounded Corner</em> (0–60 px).</td></tr>
					<tr><td><strong>Enable Tooltip</strong></td><td>Show the term name (and availability reason) on hover/focus.</td></tr>
					<tr><td><strong>Tooltip Position</strong></td><td>Above or below the swatch.</td></tr>
					<tr><td><strong>Attribute Label</strong></td><td>Show the attribute name (e.g. "Color:") above each swatch group.</td></tr>
					<tr><td><strong>Clear Selection Button</strong></td><td>Display a "Clear" link next to each group on the single product page.</td></tr>
					<tr><td><strong>Auto-Select First Variation</strong></td><td>Pre-select the first in-stock option on page load.</td></tr>
					<tr><td><strong>Out-of-Stock Style</strong></td><td>How to display unavailable swatches: cross-out line, dim opacity, hide, or no change.</td></tr>
					<tr><td><strong>Disabled / OOS Opacity</strong></td><td>Opacity for dimmed/unavailable swatches (0.1–1.0).</td></tr>
				</tbody>
			</table>
			</div>
			<?php
			self::youtube( '', 'General settings walkthrough' );
		} );

		self::accordion( 'Single Product Tab', 'sg-single', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Setting</th><th>Description</th></tr></thead>
				<tbody>
					<tr><td><strong>Enable on Single Product</strong></td><td>Master switch. When off, WooCommerce's native dropdowns are shown on product pages.</td></tr>
					<tr><td><strong>Attribute Separator</strong></td><td>Draw a subtle divider line between different attribute groups.</td></tr>
				</tbody>
			</table>
			</div>
			<?php
		} );

		self::accordion( 'Product Loop Tab', 'sg-loop', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Setting</th><th>Description</th></tr></thead>
				<tbody>
					<tr><td><strong>Enable on Product Loop</strong></td><td>Master switch for shop/archive/category pages. Off by default.</td></tr>
					<tr><td><strong>Position in Product Card</strong></td><td>Before title, after title, after price, after rating, or after add-to-cart.</td></tr>
					<tr><td><strong>Swatch Size (Width × Height)</strong></td><td>Size of each swatch inside product cards (default 32 × 32, any value above 0). Independent from the single-product size: per-attribute and per-product sizes apply to the product page only. A non-square size turns round swatches into ovals; buttons keep their content width and use the width as a minimum.</td></tr>
					<tr><td><strong>Max Swatches in Loop</strong></td><td>Cap the number of swatches shown per attribute (0 = unlimited).</td></tr>
					<tr><td><strong>More Swatches Indicator</strong></td><td>Text appended when swatches are capped, e.g. <code>+{count} more</code>.</td></tr>
					<tr><td><strong>Swap Image on Click</strong></td><td>Replace the product card thumbnail with the matching variation image when a swatch is clicked.</td></tr>
					<tr><td><strong>Lazy Load Swatch Images</strong></td><td>Add <code>loading="lazy"</code> to image swatches in loops to improve page performance.</td></tr>
				</tbody>
			</table>
			</div>
			<?php
			self::youtube( '', 'Loop swatches configuration' );
		} );

		self::accordion( 'Styling Tab', 'sg-styling', function () {
			?>
			<p>Controls the visual theme of your swatches. All values are output as CSS custom properties (<code>--bpaswc-*</code>) so changes take effect immediately — no rebuild needed.</p>
			<table class="bpaswc-docs__table">
				<thead><tr><th>Setting</th><th>Description</th></tr></thead>
				<tbody>
					<tr><td><strong>Selected Style Indicator</strong></td><td>How selected swatches are highlighted: thick border, checkmark overlay, or outer offset ring.</td></tr>
					<tr><td><strong>Selected Border / Ring Color &amp; Width</strong></td><td>Color and thickness of the selection indicator.</td></tr>
					<tr><td><strong>Gap Between Swatches</strong></td><td>Horizontal space between swatch items (0–30 px).</td></tr>
					<tr><td><strong>Gap Between Groups</strong></td><td>Vertical space between different attribute groups (0–50 px).</td></tr>
					<tr><td><strong>Theme Colors</strong></td><td>Default border, hover border, background, label color, and clear link color.</td></tr>
					<tr><td><strong>Font Sizes</strong></td><td>Per-element font size (px) for labels, tooltips, buttons, selects, and the loop counter.</td></tr>
					<tr><td><strong>Custom CSS</strong></td><td>Free-form CSS injected after the plugin stylesheet. Useful for minor tweaks without touching theme files.</td></tr>
				</tbody>
			</table>
			<?php
		} );

		self::accordion( 'Tools Tab', 'sg-tools', function () {
			?>
			<p>Export and import the <strong>global settings</strong> as a JSON file. Useful for backups or copying your configuration to another site.</p>
			<ul>
				<li><strong>Export:</strong> copy to clipboard or download as <code>.json</code>.</li>
				<li><strong>Import:</strong> paste JSON or upload a file, then click <em>Import Settings</em>. Unknown keys are ignored, missing keys fall back to defaults.</li>
			</ul>
			<p class="bpaswc-docs__notice bpaswc-docs__notice--warn">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				Attribute-level, term-level, and per-product swatch data (colors, images, tooltips) are <strong>not</strong> included in the export and will never be overwritten by an import.
			</p>
			<?php
		} );

		self::section_close();
	}

	/* ------------------------------------------------------------------ */
	/*  Section 4 — Per-Attribute & Per-Product Config                     */
	/* ------------------------------------------------------------------ */

	private static function render_per_attribute(): void {
		self::section_open(
			'per-attribute',
			'Per-Attribute &amp; Per-Product Config',
			'tag',
			'Override global defaults at three granularity levels: global → per attribute (taxonomy) → per product.'
		);

		self::accordion( 'WooCommerce Attribute Settings', 'pa-taxonomy', function () {
			?>
			<p>Navigate to <strong>WooCommerce → Attributes</strong>, click <strong>Edit</strong> on an attribute to find the swatch fields added by this plugin:</p>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Field</th><th>Effect</th></tr></thead>
				<tbody>
					<tr><td><strong>Swatch Type</strong></td><td>Overrides the global default type for this attribute on all products.</td></tr>
					<tr><td><strong>Multi-Color Layout</strong></td><td>Overrides the global multi-color layout for this attribute. Only shown while the swatch type is <em>Multi-Color Swatch</em>.</td></tr>
					<tr><td><strong>Swatch Shape Override</strong></td><td>Overrides the global shape for this attribute.</td></tr>
					<tr><td><strong>Swatch Size (Width × Height)</strong></td><td>Overrides the global swatch size on product pages, per dimension (empty = inherit that dimension). The product loop uses its own size from Settings → Product Loop, and a per-product override still wins.</td></tr>
					<tr><td><strong>Show in Product Loop</strong></td><td>Whether this attribute's swatches appear in loop/archive views.</td></tr>
				</tbody>
			</table>
			</div>
			<p>Changes here apply globally to every product that uses the attribute.</p>
			<?php
			self::youtube( '', 'Configuring per-attribute swatch settings' );
		} );

		self::accordion( 'Term-Level Swatch Data', 'pa-terms', function () {
			?>
			<p>Navigate to <strong>WooCommerce → Attributes → Configure terms</strong> and edit any term to set:</p>
			<ul>
				<li><strong>Swatch Color</strong> — hex color for <em>Color</em> type.</li>
				<li><strong>Swatch Colors</strong> — 2–5 hex colors for <em>Multi-Color</em> type.</li>
				<li><strong>Swatch Image</strong> — attachment image for <em>Image</em> type.</li>
				<li><strong>Swatch Label</strong> — custom text for <em>Button / Label</em> and <em>Select Dropdown</em> types (site-wide default; a product can override it).</li>
				<li><strong>Tooltip Text</strong> — custom tooltip overriding the term name.</li>
			</ul>
			<p>Only the fields relevant to the attribute's configured type are displayed.</p>
			<?php
			self::youtube( '', 'Setting per-term swatch data' );
		} );

		self::accordion( 'Per-Product Overrides', 'pa-product', function () {
			?>
			<p>Open any variable product in the editor and find the <strong>Swatches</strong> tab in the Product Data panel. Each variation attribute gets a card with:</p>
			<ul>
				<li><strong>Type</strong> — swatch type (overrides attribute &amp; global).</li>
				<li><strong>Shape</strong> — shape override.</li>
				<li><strong>Size (width × height)</strong> — custom swatch size for just this attribute (each field can be left empty to inherit).</li>
				<li><strong>Show in Loop</strong> — per-product loop visibility.</li>
				<li><strong>Per-term data</strong> — the column matching the resolved type: <em>Swatch Image</em>, <em>Swatch Color</em>, <em>Swatch Colors</em>, or <em>Swatch Label</em> (Button / Select). These override the term-level values for this product only.</li>
			</ul>
			<p><strong>Global vs. custom attributes.</strong> A <em>global attribute</em> (e.g. <em>Size</em>, <em>Color</em>) is configured site-wide on the attribute and term screens, so its card stays collapsed until you tick <strong>Override swatch settings for this attribute</strong>. A <em>custom product attribute</em> exists only on this product and has no taxonomy screens, so its card is always open — there is nothing to opt in to.</p>
			<p><strong>Un-ticking stops the override.</strong> The values are kept in the database (so ticking again restores them), but the attribute falls back to its type, shape, loop visibility and term data (image / colour / label / tooltip). Click <strong>Save Swatches</strong> for the change to take effect on the front end.</p>
			<p>Click <strong>Save Swatches</strong> in the panel to persist changes (saved to <code>_bpaswc_swatch_config</code> post meta via the REST API).</p>
			<?php
			self::youtube( '', 'Per-product swatch overrides' );
		} );

		self::section_close();
	}

	/* ------------------------------------------------------------------ */
	/*  Section 5 — Hooks & Filters                                        */
	/* ------------------------------------------------------------------ */

	private static function render_hooks_filters(): void {
		self::section_open(
			'hooks-filters',
			'Hooks &amp; Filters',
			'editor-code',
			'All hook names are defined as constants on <code>HookManager</code> — use the constant, not the string literal, so you benefit from IDE autocompletion.'
		);

		self::accordion( 'Extension & Registration Filters', 'hf-ext', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Hook name</th><th>Parameters</th><th>Purpose</th></tr></thead>
				<tbody>
					<tr>
						<td><code>beplus_advanced_swatches.services</code></td>
						<td><code>array $services</code></td>
						<td>Register additional services into the DI container. Return an associative array of <code>id =&gt; factory</code>.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_types</code></td>
						<td><code>array&lt;string, SwatchTypeInterface&gt; $types</code></td>
						<td>Add or replace swatch type renderers. Each value must implement <code>SwatchTypeInterface</code>.</td>
					</tr>
				</tbody>
			</table>
			</div>
			<?php
		} );

		self::accordion( 'Render Filters', 'hf-render', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Hook name</th><th>Parameters</th><th>Purpose</th></tr></thead>
				<tbody>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_html</code></td>
						<td><code>$html, $term, $group, $settings, $context</code></td>
						<td>Filter the HTML of an individual swatch item.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_wrapper</code></td>
						<td><code>$html, $product_id, $context, $data</code></td>
						<td>Filter the outer wrapper around all swatch groups for a product.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_group</code></td>
						<td><code>$html, $group, $settings, $context</code></td>
						<td>Filter the rendered HTML of one attribute group.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_classes</code></td>
						<td><code>$classes, $term_data, $type</code></td>
						<td>Filter the CSS class list on an individual swatch item.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_data</code></td>
						<td><code>$payload, $product_id, $context</code></td>
						<td>Filter the complete swatch data array for a product before rendering.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.swatch_image</code></td>
						<td><code>$url, $term_data, $context</code></td>
						<td>Override the resolved image URL for an image swatch.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.tooltip_html</code></td>
						<td><code>$html, $term_data, $settings</code></td>
						<td>Filter the tooltip markup.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.loop_position</code></td>
						<td><code>$position</code></td>
						<td>Override the resolved loop position slug.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches.attribute_loop_visible</code></td>
						<td><code>$visible, $taxonomy</code></td>
						<td>Control whether an attribute is shown in the product loop.</td>
					</tr>
				</tbody>
			</table>
			</div>
			<?php
		} );

		self::accordion( 'Action Hooks', 'hf-actions', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Hook name</th><th>Parameters</th><th>Purpose</th></tr></thead>
				<tbody>
					<tr><td><code>beplus_advanced_swatches.before_swatches</code></td><td><code>$product_id, $context, $data</code></td><td>Fires before all swatch groups are rendered.</td></tr>
					<tr><td><code>beplus_advanced_swatches.after_swatches</code></td><td><code>$product_id, $context, $data</code></td><td>Fires after all swatch groups are rendered.</td></tr>
					<tr><td><code>beplus_advanced_swatches.before_swatch_group</code></td><td><code>$group, $settings, $context</code></td><td>Fires before each attribute group.</td></tr>
					<tr><td><code>beplus_advanced_swatches.after_swatch_group</code></td><td><code>$group, $settings, $context</code></td><td>Fires after each attribute group.</td></tr>
					<tr><td><code>beplus_advanced_swatches.before_swatch_item</code></td><td><code>$term, $group, $settings, $context</code></td><td>Fires before each swatch item.</td></tr>
					<tr><td><code>beplus_advanced_swatches.after_swatch_item</code></td><td><code>$term, $group, $settings, $context</code></td><td>Fires after each swatch item.</td></tr>
				</tbody>
			</table>
			</div>

			<p>Example — append a badge after every swatch group:</p>
			<pre><code>add_action( 'beplus_advanced_swatches.after_swatch_group', function( $group ) {
    echo '&lt;span class="my-badge"&gt;' . esc_html( $group['label'] ) . '&lt;/span&gt;';
} );</code></pre>
			<?php
		} );

		self::accordion( 'Asset Load Filters', 'hf-assets', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>Filter</th><th>Parameters</th><th>Purpose</th></tr></thead>
				<tbody>
					<tr>
						<td><code>beplus_advanced_swatches _for_woocommerce _load_frontend_assets</code></td>
						<td><code>bool $should_load, bool $is_wc_context</code></td>
						<td>Force-load or suppress front-end CSS/JS. Return <code>true</code> to load on pages the plugin cannot auto-detect (page builders, custom templates).</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches _for_woocommerce _load_admin_assets</code></td>
						<td><code>bool $should_load, string $hook_suffix</code></td>
						<td>Same as above for admin assets.</td>
					</tr>
					<tr>
						<td><code>beplus_advanced_swatches _for_woocommerce _template_paths</code></td>
						<td><code>array $paths</code></td>
						<td>Prepend or append directories to the template lookup path.</td>
					</tr>
				</tbody>
			</table>
			</div>
			<?php
		} );

		self::section_close();
	}

	/* ------------------------------------------------------------------ */
	/*  Section 6 — Template Override                                      */
	/* ------------------------------------------------------------------ */

	private static function render_template_override(): void {
		self::section_open(
			'template-override',
			'Template Override',
			'layout',
			'Every swatch template can be overridden from your theme without touching plugin files.'
		);

		self::accordion( 'How It Works', 'to-how', function () {
			?>
			<p>The plugin searches for template files in this order:</p>
			<ol>
				<li><code>your-child-theme/beplus-advanced-swatches-for-woocommerce/</code></li>
				<li><code>your-theme/beplus-advanced-swatches-for-woocommerce/</code></li>
				<li><code>wp-content/plugins/beplus-advanced-swatches-for-woocommerce/templates/</code> (plugin default)</li>
			</ol>
			<p>Copy the file you want to override into your theme folder, keeping the same relative path. The plugin uses your copy instead of the bundled one.</p>
			<?php
		}, true );

		self::accordion( 'Template File Reference', 'to-files', function () {
			?>
			<div class="bpaswc-docs__table-wrap">
			<table class="bpaswc-docs__table">
				<thead><tr><th>File</th><th>Purpose</th><th>Variables available</th></tr></thead>
				<tbody>
					<tr>
						<td><code>swatch-wrapper.php</code></td>
						<td>Outer wrapper around all groups for a product.</td>
						<td><code>$product_id, $context, $data, $before, $groups, $after, $settings, $display_only</code></td>
					</tr>
					<tr>
						<td><code>swatch-group.php</code></td>
						<td>One attribute group (label + items + clear link).</td>
						<td><code>$group, $type, $attribute, $label_html, $items_html, $clear_html, $more_html, $settings, $context, $size_style</code></td>
					</tr>
					<tr>
						<td><code>swatch-item.php</code></td>
						<td>Individual swatch button. Override this for fully custom swatch markup.</td>
						<td><code>$type, $term, $group, $settings, $is_selected, $is_disabled, $attribute, $renderer</code></td>
					</tr>
					<tr>
						<td><code>tooltip.php</code></td>
						<td>Tooltip element.</td>
						<td><code>$term, $settings, $id</code></td>
					</tr>
					<tr>
						<td><code>partials/single-swatches.php</code></td>
						<td>Wrapper injected next to each native select on the product page.</td>
						<td><code>$product_id, $html, $attribute, $separators</code></td>
					</tr>
					<tr>
						<td><code>partials/loop-swatches.php</code></td>
						<td>Wrapper injected into the product loop card.</td>
						<td><code>$product_id, $html</code></td>
					</tr>
				</tbody>
			</table>
			</div>
			<?php
			self::youtube( '', 'Creating a custom swatch template' );
		} );

		self::accordion( 'Example: Custom swatch-item.php', 'to-example', function () {
			?>
			<p>Create <code>your-theme/beplus-advanced-swatches-for-woocommerce/swatch-item.php</code>:</p>
			<pre><code>&lt;?php
// $type, $term, $group, $settings, $is_selected, $is_disabled, $attribute, $renderer
// are available in scope.
$classes    = $renderer-&gt;build_classes( $term, $settings, $is_selected, $is_disabled, $term['shape'] );
$tooltip_id = $renderer-&gt;tooltip_link( $term, $settings );
$attributes = $renderer-&gt;build_attributes( $term, $attribute, $is_disabled, $is_selected, $tooltip_id );
?&gt;
&lt;span class="&lt;?php echo esc_attr( implode( ' ', $classes ) ); ?&gt;"&lt;?php echo $attributes; ?&gt;&gt;
    &lt;?php echo esc_html( $term['name'] ); ?&gt;
    &lt;?php echo $renderer-&gt;render_tooltip( $term, $settings, $tooltip_id ); ?&gt;
&lt;/span&gt;</code></pre>
			<p>Always build the item through the renderer's helpers. They emit the classes, the ARIA state, the loop image-swap payload (<code>data-image</code>, <code>data-image-srcset</code>, …) and the <code>aria-describedby</code> tooltip link. Re-deriving them by hand is how an override silently loses click-to-swap. Copy the shipped <code>templates/swatch-item.php</code> as the starting point.</p>
			<?php
		} );

		self::section_close();
	}

	/* ------------------------------------------------------------------ */
	/*  Section 7 — FAQ & Troubleshooting                                  */
	/* ------------------------------------------------------------------ */

	private static function render_faq(): void {
		self::section_open(
			'faq',
			'FAQ &amp; Troubleshooting',
			'sos'
		);

		$faqs = array(
			array(
				'q' => 'Why are swatches not showing on the product page?',
				'a' => '<p>Check the following:</p><ul>
					<li><strong>Single Product is enabled:</strong> Settings → Single Product → Enable on Single Product must be on.</li>
					<li><strong>The product is variable:</strong> swatches only replace dropdowns on variable products with variations.</li>
					<li><strong>Swatch type is not "Select":</strong> the Select type renders an enhanced dropdown, not a visual swatch. Change the attribute type to Color, Image, or Button.</li>
					<li><strong>No variations created yet:</strong> WooCommerce must have at least one saved variation for the attribute selector to appear.</li>
				</ul>',
			),
			array(
				'q' => 'Why do swatches show on the product page but not in the shop or archive?',
				'a' => '<p>Loop swatches are <strong>disabled by default</strong>. Go to <strong>Settings → Product Loop → Enable on Product Loop</strong> and turn it on.</p>',
			),
			array(
				'q' => 'Why doesn\'t clicking a swatch update the price or enable "Add to Cart"?',
				'a' => '<p>The plugin syncs swatch clicks into WooCommerce\'s hidden <code>&lt;select&gt;</code> field. If this is broken, check:</p>
					<ul>
						<li>The <code>wc-add-to-cart-variation</code> script is loading — it is required.</li>
						<li>No JS error in the browser console (open DevTools → Console).</li>
						<li>A caching or JS minification plugin is not stripping <code>data-attribute</code> / <code>data-value</code> attributes from the swatch markup.</li>
					</ul>',
			),
			array(
				'q' => 'Why do some swatches appear crossed out or dimmed?',
				'a' => '<p>Those swatches are for <strong>out-of-stock or unavailable variations</strong>. This is intentional — users can hover to see why. You can change the visual style under <strong>Settings → General → Out-of-Stock Swatch Style</strong> (cross-out, dim, hide, or none).</p>',
			),
			array(
				'q' => 'Why doesn\'t the product gallery show all images after selecting a variation?',
				'a' => '<p>This is handled automatically by the plugin for WooCommerce\'s <strong>block Product Gallery</strong> (used in block themes). If you are using a classic theme the gallery is controlled by WooCommerce\'s own flexslider; make sure your theme\'s <code>woocommerce_single_product_image_thumbnail_html</code> filter is not stripping images.</p>',
			),
			array(
				'q' => 'Why are styles not applying or swatches looking unstyled?',
				'a' => '<p>The front-end stylesheet only loads on WooCommerce pages, pages containing the <code>[beplus_product_swatches]</code> shortcode, or pages/block templates that contain a WooCommerce block. If your product page is delivered through a custom template or page builder, add this to your theme\'s <code>functions.php</code>:</p>
					<pre><code>add_filter( \'beplus_advanced_swatches_for_woocommerce_load_frontend_assets\', \'__return_true\' );</code></pre>',
			),
			array(
				'q' => 'Can I use the shortcode outside the product page?',
				'a' => '<p>Yes. <code>[beplus_product_swatches product_id="123"]</code> renders a <strong>display-only</strong> swatch preview for any variable product on any page. The swatches are decorative — they do not connect to a WooCommerce variations form, so they cannot select a variation or add to cart. Use the <code>context</code> attribute (<code>single</code> or <code>loop</code>) to control presentation.</p>',
			),
			array(
				'q' => 'How do I add swatches to a Gutenberg or block template?',
				'a' => '<p>Use the <strong>Product Swatches</strong> block (found under the <em>Beplus Advanced Swatches</em> block category in the block inserter). Like the shortcode, this renders a display-only preview. For fully interactive swatches in a block template, place the block inside a <em>Single Product</em> or <em>WooCommerce Product</em> block context so the variations form is present.</p>',
			),
		);

		foreach ( $faqs as $i => $faq ) {
			self::accordion(
				$faq['q'],
				'faq-' . $i,
				function () use ( $faq ) {
					echo wp_kses_post( $faq['a'] );
				}
			);
		}

		self::section_close();
	}
}
