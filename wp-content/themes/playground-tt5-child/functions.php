<?php
/**
 * Practice hooks for the Twenty Twenty-Five child theme.
 *
 * Block themes load layout from theme.json. This file is the PHP entry point,
 * in the same way a Laravel service provider is the PHP entry point for a package.
 *
 * @package PlaygroundTT5Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load the child stylesheet on the front and in the block editor.
 */
function playground_tt5_child_enqueue() {
	wp_enqueue_style(
		'playground-tt5-child',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'playground_tt5_child_enqueue' );
add_action( 'enqueue_block_editor_assets', 'playground_tt5_child_enqueue' );
