<?php
/**
 * Plugin Name: Playground Blocks
 * Description: Example Gutenberg blocks for the local WordPress practice site. Includes a static Testimonial block and a dynamic Latest products block.
 * Version: 1.0.0
 * Requires at least: 6.7
 * Requires PHP: 8.0
 * Author: Playground
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: playground-blocks
 *
 * @package PlaygroundBlocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Playground category in the block inserter.
 *
 * @param array[] $categories Existing categories.
 * @return array[]
 */
function playground_blocks_categories( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'playground',
			'title' => __( 'Playground', 'playground-blocks' ),
		)
	);

	return $categories;
}
add_filter( 'block_categories_all', 'playground_blocks_categories' );

/**
 * Register each compiled block directory.
 */
function playground_blocks_register() {
	$blocks = array( 'testimonial', 'latest-products' );

	foreach ( $blocks as $block ) {
		$path = __DIR__ . '/build/' . $block;
		if ( file_exists( $path . '/block.json' ) ) {
			register_block_type( $path );
		}
	}
}
add_action( 'init', 'playground_blocks_register' );

/**
 * Show a notice when the committed build output is missing.
 */
function playground_blocks_missing_build_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	if ( file_exists( __DIR__ . '/build/testimonial/block.json' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Playground Blocks is active, but the compiled files are missing. In wp-content/plugins/playground-blocks run npm install, then npm run build.', 'playground-blocks' );
	echo '</p></div>';
}
add_action( 'admin_notices', 'playground_blocks_missing_build_notice' );

/**
 * Render the dynamic block from Elementor or any shortcode widget.
 *
 * Example: [playground_latest_products count="3" title="Latest from the shop"]
 *
 * @param array<string, string>|string $atts Shortcode attributes.
 * @return string
 */
function playground_blocks_latest_products_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'count' => 3,
			'title' => __( 'Latest products', 'playground-blocks' ),
		),
		$atts,
		'playground_latest_products'
	);

	$html = render_block(
		array(
			'blockName'    => 'playground/latest-products',
			'attrs'        => array(
				'count' => (int) $atts['count'],
				'title' => (string) $atts['title'],
			),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);

	return is_string( $html ) ? $html : '';
}
add_shortcode( 'playground_latest_products', 'playground_blocks_latest_products_shortcode' );
