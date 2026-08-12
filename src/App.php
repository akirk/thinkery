<?php
/**
 * Thinkery WpApp integration.
 *
 * @package Thinkery
 */

namespace ThinkeryApp;

use WpApp\BaseApp;
use WpApp\WpApp;

/**
 * Hosts the Thinkery frontend as a standalone WordPress app.
 */
class App extends BaseApp {
	/**
	 * Set up the WpApp instance.
	 */
	public function __construct() {
		$this->app = new WpApp(
			$this->get_template_dir(),
			'thinkery',
			array(
				'require_login'         => true,
				'require_capability'    => 'edit_posts',
				'app_name'              => 'Thinkery',
				'app_name_textdomain'   => 'thinkery',
				'my_apps'               => true,
				'show_dark_mode_toggle' => false,
			)
		);

		$plugin_file = dirname( __DIR__ ) . '/thinkery.php';
		$style_file  = dirname( __DIR__ ) . '/css/thinkery.css';
		wp_app_enqueue_style(
			'thinkery',
			plugins_url( 'css/thinkery.css', $plugin_file ),
			array(),
			file_exists( $style_file ) ? (string) filemtime( $style_file ) : THINKERY_VERSION,
			'thinkery'
		);
		$script_file = dirname( __DIR__ ) . '/thinkery.js';
		wp_enqueue_script( 'jquery' );
		wp_app_enqueue_script( 'jquery.cookie', plugins_url( 'js/jquery.cookie.js', $plugin_file ), array(), '1.0', true, 'thinkery' );
		wp_app_enqueue_script( 'jquery.highlight', plugins_url( 'js/jquery.highlight.js', $plugin_file ), array(), '1.0', true, 'thinkery' );
		wp_app_enqueue_script( 'jquery.ui-1.10.0.custom', plugins_url( 'js/jquery.ui-1.10.0.custom.js', $plugin_file ), array(), '1.10.0', true, 'thinkery' );
		wp_app_enqueue_script( 'jquery.tiptip', plugins_url( 'js/jquery.tiptip.js', $plugin_file ), array(), '1.0', true, 'thinkery' );
		wp_app_enqueue_script( 'jquery.thinkeryAutocompleter', plugins_url( 'js/jquery.thinkeryAutocompleter.js', $plugin_file ), array(), '1.0', true, 'thinkery' );
		wp_app_enqueue_script(
			'thinkery',
			plugins_url( 'thinkery.js', $plugin_file ),
			array(),
			file_exists( $script_file ) ? (string) filemtime( $script_file ) : THINKERY_VERSION,
			true,
			'thinkery'
		);
	}

	/**
	 * Return the app template directory.
	 *
	 * @return string
	 */
	protected function get_template_dir(): string {
		return dirname( __DIR__ ) . '/templates/thinkery';
	}

	/**
	 * Thinkery uses WordPress posts, terms, and post meta for storage.
	 */
	protected function setup_database(): void {}

	/**
	 * Register the app home and tag views.
	 */
	protected function setup_routes(): void {
		$this->app->route( '' );
		$this->app->route( '{tag}', 'things.php' );
	}

	/**
	 * Add Thinkery to the WpApp masterbar.
	 */
	protected function setup_menu(): void {
		$this->app->add_menu_item( 'all', __( 'All Things', 'thinkery' ), home_url( '/thinkery/' ) );
		$this->app->add_menu_item( 'import', __( 'Import', 'thinkery' ), admin_url( 'admin.php?import=thinkery' ) );
	}

}
