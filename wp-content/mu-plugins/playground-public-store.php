<?php
/**
 * Plugin Name: Playground public store
 * Description: Keeps this local WooCommerce site out of Coming Soon mode so product and checkout pages stay reachable. Delete this file if you want to practice Coming Soon itself.
 * Version: 1.0.0
 *
 * @package Playground
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce turns Coming Soon on when the dashboard is opened for the first
 * time. Put the local practice store back to Live after that.
 */
function playground_public_store_force_live() {
	if ( 'yes' !== get_option( 'woocommerce_coming_soon' ) ) {
		return;
	}

	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_store_pages_only', 'no' );
}
add_action( 'init', 'playground_public_store_force_live', 20 );
add_action( 'admin_init', 'playground_public_store_force_live', 999 );
