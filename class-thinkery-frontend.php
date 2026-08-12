<?php
/**
 * Thinkery frontend integrations that are independent of routing.
 *
 * WpApp exclusively owns the /thinkery/ routes and template rendering.
 *
 * @package Thinkery
 */

/**
 * Non-routing frontend behavior for Thinkery.
 */
class Thinkery_Frontend {
	/**
	 * Contains a reference to the Thinkery class.
	 *
	 * @var Thinkery
	 */
	private $thinkery;

	/**
	 * Constructor.
	 *
	 * @param Thinkery $thinkery Main plugin instance.
	 */
	public function __construct( Thinkery $thinkery ) {
		$this->thinkery = $thinkery;
		$this->register_hooks();
	}

	/**
	 * Register non-routing hooks.
	 */
	private function register_hooks() {
		add_filter( 'post_type_link', array( $this, 'thinkery_post_link' ), 10, 4 );
		add_action( 'init', array( $this, 'register_thinkery_sidebar' ) );
		add_action( 'wp_ajax_thinkery_publish', array( $this, 'frontend_publish_post' ) );
	}

	/**
	 * Register the legacy widget areas used by the app template.
	 */
	public function register_thinkery_sidebar() {
		register_sidebar(
			array(
				'name'          => 'Thinkery Topbar',
				'id'            => 'thinkery-topbar',
				'before_widget' => '<div class="thinkery-main-widget">',
				'after_widget'  => '</div>',
				'before_title'  => '<h1>',
				'after_title'   => '</h1>',
			)
		);
		register_sidebar(
			array(
				'name'          => 'Thinkery Sidebar',
				'id'            => 'thinkery-sidebar',
				'before_widget' => '<div class="thinkery-widget">',
				'after_widget'  => '</div>',
				'before_title'  => '<h5>',
				'after_title'   => '</h5>',
			)
		);
	}

	/**
	 * Create a post from the app's inline editor.
	 */
	public function frontend_publish_post() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'thinkery_publish' ) ) {
			wp_die( esc_html__( 'Invalid request.', 'thinkery' ), '', array( 'response' => 403 ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_title'   => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
				'post_content' => isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '',
				'post_status'  => isset( $_POST['status'] ) && 'publish' === $_POST['status'] ? 'publish' : 'private',
			)
		);
		$result = is_wp_error( $post_id ) ? 'error' : 'success';

		if ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && 'xmlhttprequest' === strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) ) ) {
			echo esc_html( $result );
			wp_die();
		}

		wp_safe_redirect( wp_get_referer() ?: home_url( '/thinkery/' ) );
		exit;
	}

	/**
	 * Link Thinkery items to their saved source URL.
	 *
	 * @param string  $post_link Generated permalink.
	 * @param WP_Post $post      Post object.
	 * @return string
	 */
	public function thinkery_post_link( $post_link, WP_Post $post ) {
		if ( Thinkery_Things::CPT === $post->post_type ) {
			return get_the_guid( $post );
		}
		return $post_link;
	}
}
