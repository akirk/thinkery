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
		add_action( 'wp_ajax_thinkery_load_next_page', array( $this, 'ajax_load_next_page' ) );
		add_action( 'wp_ajax_thinkery_update_thing', array( $this, 'ajax_update_thing' ) );
	}

	/**
	 * Update a Thing from the app controls.
	 */
	public function ajax_update_thing() {
		check_ajax_referer( 'thinkery_update_thing', 'nonce' );
		$post_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$post    = get_post( $post_id );
		if ( ! $post || Thinkery_Things::CPT !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( 'invalid-thing', 403 );
		}

		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		switch ( $operation ) {
			case 'archive':
				$result = wp_trash_post( $post_id );
				break;
			case 'unarchive':
				$result = wp_untrash_post( $post_id );
				break;
			case 'privacy':
				$result = wp_update_post( array( 'ID' => $post_id, 'post_status' => ! empty( $_POST['private'] ) ? 'private' : 'publish' ), true );
				break;
			case 'pin':
				update_post_meta( $post_id, 'pinned', isset( $_POST['pinned'] ) ? absint( $_POST['pinned'] ) : 0 );
				$result = $post_id;
				break;
			default:
				wp_send_json_error( 'invalid-operation', 400 );
		}

		if ( ! $result || is_wp_error( $result ) ) {
			wp_send_json_error( 'update-failed', 500 );
		}
		wp_send_json_success( self::serialize_thing( get_post( $post_id ) ) );
	}

	/**
	 * Return the query arguments that may be reused for endless scrolling.
	 *
	 * @param array $query_vars Query arguments.
	 * @return array
	 */
	public static function get_minimal_query_vars( array $query_vars ) {
		$allowed = array( 'post_type', 'post_status', 'posts_per_page', 'order', 'orderby', 'tax_query', 's' );
		return array_filter( array_intersect_key( $query_vars, array_flip( $allowed ) ) );
	}

	/**
	 * Convert a Thing into the shape consumed by the legacy UI.
	 *
	 * @param WP_Post $post Thing post.
	 * @return array
	 */
	public static function serialize_thing( WP_Post $post ) {
		$thing_tags      = get_the_term_list( $post->ID, Thinkery_Things::TAG );
		$thing_tag_names = wp_get_post_terms( $post->ID, Thinkery_Things::TAG, array( 'fields' => 'names' ) );
		if ( is_wp_error( $thing_tags ) ) {
			$thing_tags = '';
		}
		if ( is_wp_error( $thing_tag_names ) ) {
			$thing_tag_names = array();
		}

		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );

		return array(
			'_id'        => $post->ID,
			'title'      => $title,
			'date'       => get_the_time( 'Y,m,d,H,i,s', $post ),
			'pinned'     => (bool) get_post_meta( $post->ID, 'pinned', true ),
			'tags'       => $thing_tags ? $thing_tags : '',
			'textTags'   => implode( ' ', $thing_tag_names ),
			'classNames' => array(),
			'html'       => $post->post_content,
			'note'       => '',
			'url'        => $post->guid,
			'permalink'  => $post->guid,
			'private'    => 'publish' !== $post->post_status,
			'archived'   => 'trash' === $post->post_status,
			'canEdit'    => current_user_can( 'edit_post', $post->ID ),
		);
	}

	/**
	 * Load another signed page of the current Things query.
	 */
	public function ajax_load_next_page() {
		if ( ! isset( $_POST['query_vars'], $_POST['qv_sign'], $_POST['page'] ) ) {
			wp_send_json_error( 'invalid-request', 400 );
		}

		$query_vars = wp_unslash( $_POST['query_vars'] );
		$signature  = sanitize_text_field( wp_unslash( $_POST['qv_sign'] ) );
		if ( ! hash_equals( sha1( wp_salt( 'nonce' ) . $query_vars ), $signature ) ) {
			wp_send_json_error( 'invalid-signature', 403 );
		}

		$query_args = json_decode( $query_vars, true );
		if ( ! is_array( $query_args ) ) {
			wp_send_json_error( 'invalid-query', 400 );
		}

		$query_args['paged'] = absint( $_POST['page'] ) + 1;
		$query               = new WP_Query( $query_args );
		$things              = array_map( array( __CLASS__, 'serialize_thing' ), $query->posts );
		wp_reset_postdata();

		wp_send_json_success(
			array(
				'things'       => $things,
				'current_page' => $query_args['paged'],
				'max_page'     => (int) $query->max_num_pages,
			)
		);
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
