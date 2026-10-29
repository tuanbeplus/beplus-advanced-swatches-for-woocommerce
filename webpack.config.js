/**
 * Webpack configuration for Beplus Advanced Swatches for WooCommerce.
 *
 * Compiles SCSS -> minified CSS and bundles/jQuery-based JS, emitting
 * WordPress `*.asset.php` dependency manifests for every JS entry.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

const path = require( 'path' );
const MiniCssExtractPlugin = require( 'mini-css-extract-plugin' );
const CssMinimizerPlugin = require( 'css-minimizer-webpack-plugin' );
const TerserPlugin = require( 'terser-webpack-plugin' );
const DependencyExtractionWebpackPlugin = require( '@wordpress/dependency-extraction-webpack-plugin' );
const RemoveEmptyScriptsPlugin = require( 'webpack-remove-empty-scripts' );

module.exports = ( env, argv ) => {
	const isProduction = argv.mode === 'production';

	return {
		entry: {
			'assets/js/swatches': './assets/js/src/swatches.js',
			'assets/css/swatches': './assets/scss/swatches.scss',
			'admin/js/settings': './admin/js/src/settings.js',
			'admin/css/admin': './admin/scss/admin.scss',
		},
		output: {
			path: path.resolve( __dirname ),
			filename: '[name].js',
			clean: false,
		},
		devtool: isProduction ? false : 'source-map',
		module: {
			rules: [
				{
					test: /\.scss$/,
					use: [
						MiniCssExtractPlugin.loader,
						{
							loader: 'css-loader',
							options: { sourceMap: ! isProduction, importLoaders: 2 },
						},
						{
							loader: 'postcss-loader',
							options: {
								sourceMap: ! isProduction,
								postcssOptions: {
									plugins: [ require( 'autoprefixer' ) ],
								},
							},
						},
						{
							loader: 'sass-loader',
							options: {
								sourceMap: ! isProduction,
								sassOptions: { outputStyle: 'compressed' },
							},
						},
					],
				},
			],
		},
		optimization: {
			minimize: isProduction,
			minimizer: [ new TerserPlugin(), new CssMinimizerPlugin() ],
		},
		plugins: [
			new MiniCssExtractPlugin( { filename: '[name].css' } ),
			new RemoveEmptyScriptsPlugin(),
			new DependencyExtractionWebpackPlugin( {
				combineAssets: false,
				useDefaults: true,
			} ),
		],
		externals: {
			jquery: 'jQuery',
		},
	};
};
