<?php
/**
 * Finish a local practice site after WordPress and the plugins are installed.
 *
 * Run from the host with:
 *   docker compose --profile cli run -T --rm wpcli eval-file /var/www/html/playground-configure-site.php
 *
 * The script is safe to run more than once.
 *
 * @package Playground
 */

if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "This file must run inside WordPress.\n" );
	exit( 1 );
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	fwrite( STDERR, "Run this file with wp eval-file.\n" );
	exit( 1 );
}

if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

/**
 * Stop the script when a required plugin is not active.
 *
 * @param string $plugin Plugin basename, for example woocommerce/woocommerce.php.
 */
function playground_require_plugin( $plugin ) {
	if ( ! is_plugin_active( $plugin ) ) {
		WP_CLI::error( 'Required plugin is not active: ' . $plugin );
	}

	WP_CLI::log( 'Active: ' . $plugin );
}

/**
 * Publish a page when that slug does not exist yet.
 *
 * @param string $slug    Page slug.
 * @param string $title   Page title.
 * @param string $content Block markup.
 * @return int
 */
function playground_ensure_page( $slug, $title, $content ) {
	$existing = get_page_by_path( $slug );
	if ( $existing instanceof WP_Post ) {
		WP_CLI::log( 'Page already exists: ' . $slug );
		return (int) $existing->ID;
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => $content,
		),
		true
	);

	if ( is_wp_error( $page_id ) ) {
		WP_CLI::error( $page_id->get_error_message() );
	}

	WP_CLI::log( 'Created page: ' . $slug );
	return (int) $page_id;
}

playground_require_plugin( 'elementor/elementor.php' );
playground_require_plugin( 'woocommerce/woocommerce.php' );
playground_require_plugin( 'advanced-custom-fields/acf.php' );
playground_require_plugin( 'playground-blocks/playground-blocks.php' );

update_option( 'blogdescription', 'Local practice for Gutenberg, Elementor, and WooCommerce.' );
update_option( 'blog_public', '0' );
update_option( 'timezone_string', 'Europe/London' );

// Elementor shows an onboarding screen until this flag is set.
update_option( 'elementor_onboarded', 1 );

// WooCommerce 9.6+ hides a new store behind Coming Soon after the first
// dashboard visit. Set the store live here as well. The mu-plugin keeps it
// live if a later admin request turns Coming Soon back on.
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );
update_option(
	'woocommerce_onboarding_profile',
	array(
		'skipped'   => true,
		'completed' => true,
		'industry'  => array(
			array( 'slug' => 'other' ),
		),
	)
);
update_option( 'woocommerce_task_list_hidden', 'yes' );
update_option( 'woocommerce_allow_tracking', 'no' );
delete_transient( '_wc_activation_redirect' );

update_option( 'woocommerce_store_address', '1 Practice Street' );
update_option( 'woocommerce_store_city', 'London' );
update_option( 'woocommerce_default_country', 'GB' );
update_option( 'woocommerce_store_postcode', 'SW1A 1AA' );
update_option( 'woocommerce_currency', 'GBP' );
update_option( 'woocommerce_calc_taxes', 'no' );
update_option( 'woocommerce_coming_soon', 'no' );

if ( class_exists( 'WC_Install' ) ) {
	WC_Install::create_pages();
	WP_CLI::log( 'WooCommerce pages are installed.' );
}

try {
	if ( function_exists( 'WC' ) && WC() ) {
		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways['cod'] ) ) {
			$gateways['cod']->update_option( 'enabled', 'yes' );
			WP_CLI::log( 'Enabled cash on delivery.' );
		}
	}
} catch ( Throwable $e ) {
	WP_CLI::warning( 'Could not enable cash on delivery: ' . $e->getMessage() );
}

$existing_product = get_page_by_path( 'practice-hoodie', OBJECT, 'product' );
if ( $existing_product instanceof WP_Post ) {
	WP_CLI::log( 'Sample product already exists.' );
} elseif ( class_exists( 'WC_Product_Simple' ) ) {
	$product = new WC_Product_Simple();
	$product->set_name( 'Practice Hoodie' );
	$product->set_slug( 'practice-hoodie' );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_description( 'A sample product for checkout practice. It is virtual, so checkout does not ask for shipping.' );
	$product->set_short_description( 'Sample hoodie for the skills-test playground.' );
	$product->set_regular_price( '42' );
	$product->set_virtual( true );
	$product->set_sku( 'PRACTICE-HOODIE' );
	$product->set_stock_status( 'instock' );
	$product->set_manage_stock( false );
	try {
		$product_id = $product->save();
		WP_CLI::log( 'Created sample product ' . (int) $product_id . '.' );
	} catch ( Throwable $e ) {
		WP_CLI::warning( 'Could not create the sample product: ' . $e->getMessage() );
	}
} else {
	WP_CLI::warning( 'WooCommerce product class was not available. Skip the sample product.' );
}

$block_page = <<<'HTML'
<!-- wp:paragraph -->
<p>This page is for the block editor. Open it with Edit, then insert the <strong>Testimonial</strong> block from the Playground category. The list below is the dynamic Latest products block. It is rendered by PHP on each request.</p>
<!-- /wp:paragraph -->

<!-- wp:playground/latest-products {"count":3,"title":"Latest from the shop"} /-->
HTML;

$elementor_page = <<<'HTML'
<!-- wp:paragraph -->
<p>Leave the block editor and open this page with <strong>Edit with Elementor</strong>. Build a section here. Gutenberg and Elementor should stay on different pages. You can still drop the shortcode [playground_latest_products count="3"] into an Elementor Shortcode widget.</p>
<!-- /wp:paragraph -->
HTML;

$front_id = playground_ensure_page(
	'block-practice',
	'Block practice',
	$block_page
);
playground_ensure_page(
	'elementor-practice',
	'Elementor practice',
	$elementor_page
);

// Only take over a fresh "latest posts" homepage. Do not undo a later choice.
if ( 'posts' === get_option( 'show_on_front' ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $front_id );
	WP_CLI::log( 'Set the homepage to the Block practice page.' );
}

$parent = wp_get_theme( 'twentytwentyfive' );
$child  = wp_get_theme( 'playground-tt5-child' );
if ( $parent->exists() && $child->exists() ) {
	switch_theme( 'playground-tt5-child' );
	WP_CLI::log( 'Activated the Playground TT5 Child theme.' );
} else {
	WP_CLI::warning( 'Twenty Twenty-Five is not in this WordPress copy. The child theme was left inactive.' );
}

$registry = WP_Block_Type_Registry::get_instance();
foreach ( array( 'playground/testimonial', 'playground/latest-products' ) as $block_name ) {
	if ( ! $registry->is_registered( $block_name ) ) {
		WP_CLI::error( 'Block is not registered: ' . $block_name . '. Run npm run build in the plugin and check build/.' );
	}
	WP_CLI::log( 'Registered block: ' . $block_name );
}

$rendered = render_block(
	array(
		'blockName'    => 'playground/latest-products',
		'attrs'        => array(
			'count' => 3,
			'title' => 'Latest from the shop',
		),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	)
);

if ( ! is_string( $rendered ) || false === strpos( $rendered, 'playground-latest-products' ) ) {
	WP_CLI::error( 'The dynamic block did not render.' );
}

if ( false === strpos( $rendered, 'Practice Hoodie' ) ) {
	WP_CLI::warning( 'The dynamic block rendered, but the sample product title was not in the HTML.' );
} else {
	WP_CLI::log( 'Dynamic block rendered the sample product.' );
}

flush_rewrite_rules( false );
WP_CLI::success( 'Practice site configuration is complete.' );
