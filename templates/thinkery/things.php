<?php
/**
 * This is the main /thinkery/ template.
 *
 * @package Thinkery
 */

$thinkery = Thinkery::get_instance();
$route_params = isset( $wp_app_route['params'] ) && is_array( $wp_app_route['params'] ) ? $wp_app_route['params'] : array();
$thinkery_tag = isset( $route_params['tag'] ) ? sanitize_title( (string) $route_params['tag'] ) : '';
$json_things = array();
$things_args = array(
		'post_type'   => Thinkery_Things::CPT,
		'post_status' => array( 'publish', 'private', 'draft', 'trash' ),
);
if ( isset( $_GET['s'] ) && is_string( $_GET['s'] ) ) {
	$things_args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
}
if ( $thinkery_tag ) {
	$things_args['tax_query'] = array(
		array(
			'taxonomy' => Thinkery_Things::TAG,
			'field'    => 'slug',
			'terms'    => $thinkery_tag,
		),
	);
}
$things = new WP_Query( $things_args );

$tags = get_terms(
	array(
		'taxonomy'   => Thinkery_Things::TAG,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
$json_tags = array();
include __DIR__ . '/header.php'; ?>
<section id="things">
	<form action="/js/bulk.php" name="bulk" method="post">
		<ul class="things">
		<?php

		$first_post = false;
		if ( ! $things->have_posts() ) {
			include __DIR__ . '/list/no-thing.php';
		}
		while ( $things->have_posts() ) {
			$things->the_post();
			if ( ! $first_post ) {
				$first_post = $post;
			}
			include __DIR__ . '/list/thing.php';
			$json_thing = array(
				'_id'    => get_the_ID(),
				'title'  => get_the_title(),
				'date'  => get_the_time( 'Y,m,d,H,i,s' ),
				'pinned' => get_post_meta( get_the_ID(), 'pinned' ),
				'tags'   => get_the_term_list( get_the_ID(), Thinkery_Things::TAG ),
				'classNames'   => array(),
				'html'   => get_the_content(),
				'url'   => get_the_permalink(),
				'private' => 'publish' !== get_post_status(),
			);
			if ( ! $json_thing['tags'] ) {
				$json_thing['tags'] = '';
			}
			$json_things[] = $json_thing;
		}
		?>
		</ul>
	</form>
</section>
<?php if ( $first_post instanceof WP_Post ) : ?>
	<section id="flyout" class="show-thing">
		<?php
		setup_postdata( $first_post );
		include __DIR__ . '/flyout.php';
		?>
	</section>
<?php endif; ?>

<?php
wp_add_inline_script( 'thinkery', 'Thinkery.load( ' . wp_json_encode( $json_things ) . ', ' . wp_json_encode( $json_tags ) . ' );' );
include __DIR__ . '/footer.php';
wp_reset_postdata();
