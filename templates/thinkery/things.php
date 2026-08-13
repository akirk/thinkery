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

$first_post = false;
foreach ( $things->posts as $post ) {
	if ( ! $first_post ) {
		$first_post = $post;
	}
	$json_things[] = Thinkery_Frontend::serialize_thing( $post );
}
wp_reset_postdata();

include __DIR__ . '/header.php'; ?>
<section id="things" style="overflow-y: auto;">
	<form action="/js/bulk.php" name="bulk" method="post">
		<ul class="things">
		<?php

		if ( empty( $json_things ) ) {
			include __DIR__ . '/list/no-thing.php';
		}
		foreach ( $things->posts as $post ) {
			$GLOBALS['post'] = $post;
			setup_postdata( $post );
			include __DIR__ . '/list/thing.php';
		}
		?>
		</ul>
	</form>
</section>
<?php if ( $first_post instanceof WP_Post ) : ?>
	<section id="flyout" class="show-thing">
		<?php
		$GLOBALS['post'] = $first_post;
		setup_postdata( $first_post );
		include __DIR__ . '/flyout.php';
		?>
	</section>
<?php endif; ?>

<?php
$query_vars = wp_json_encode( Thinkery_Frontend::get_minimal_query_vars( $things_args ) );
$initial_state = array(
	'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
	'appUrl'      => home_url( '/thinkery/' ),
	'updateNonce' => wp_create_nonce( 'thinkery_update_thing' ),
	'queryVars'   => $query_vars,
	'qvSign'      => sha1( wp_salt( 'nonce' ) . $query_vars ),
	'currentPage' => 1,
	'maxPage'     => (int) $things->max_num_pages,
	'things'      => $json_things,
	'tags'        => $json_tags,
);
?>
<script>window.wpThinkeryInitialState = <?php echo wp_json_encode( $initial_state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded script data. ?>; console.log('[Thinkery] Page state emitted', window.wpThinkeryInitialState);</script>
<?php
include __DIR__ . '/footer.php';
wp_reset_postdata();
