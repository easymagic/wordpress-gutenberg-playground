<?php
/**
 * Server render for the Latest products block.
 *
 * WordPress includes this file while the block renders. $attributes, $content,
 * and $block are already in scope.
 *
 * @package PlaygroundBlocks
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content. Empty for this block.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$count = isset( $attributes['count'] ) ? (int) $attributes['count'] : 3;
$count = max( 1, min( 12, $count ) );
$title = isset( $attributes['title'] ) ? (string) $attributes['title'] : '';

$use_products = class_exists( 'WooCommerce' );
$post_type    = $use_products ? 'product' : 'post';

$query_args = array(
	'post_type'           => $post_type,
	'posts_per_page'      => $count,
	'post_status'         => 'publish',
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);

$query = new WP_Query( $query_args );

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'playground-latest-products',
	)
);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( '' !== $title ) : ?>
		<h2 class="playground-latest-products__heading"><?php echo esc_html( $title ); ?></h2>
	<?php endif; ?>

	<?php if ( ! $use_products ) : ?>
		<p class="playground-latest-products__notice">
			<?php esc_html_e( 'WooCommerce is not active. Showing the latest posts instead.', 'playground-blocks' ); ?>
		</p>
	<?php endif; ?>

	<?php if ( ! $query->have_posts() ) : ?>
		<p class="playground-latest-products__empty">
			<?php esc_html_e( 'Nothing published yet.', 'playground-blocks' ); ?>
		</p>
	<?php else : ?>
		<ul class="playground-latest-products__list">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				$product = ( $use_products && function_exists( 'wc_get_product' ) ) ? wc_get_product( get_the_ID() ) : null;
				?>
				<li class="playground-latest-products__item">
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="playground-latest-products__thumb" href="<?php echo esc_url( get_permalink() ); ?>">
							<?php
							// Practice target: add fetchpriority="high" on the first image and loading="lazy" on the rest.
							the_post_thumbnail( 'medium' );
							?>
						</a>
					<?php endif; ?>
					<a class="playground-latest-products__title" href="<?php echo esc_url( get_permalink() ); ?>">
						<?php echo esc_html( get_the_title() ); ?>
					</a>
					<?php if ( $product ) : ?>
						<span class="playground-latest-products__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
					<?php endif; ?>
				</li>
			<?php endwhile; ?>
		</ul>
	<?php endif; ?>
</div>
<?php
wp_reset_postdata();
