<?php
/**
 * Plugin Name: Thinkery
 * Plugin author: Alex Kirk
 * Plugin URI: https://github.com/akirk/thinkery
 * Version: 0.1+07284620385a
 *
 * Description: The new home for thinkery.me
 *
 * License: GPL2
 * Text Domain: thinkery
 * Domain Path: /languages/
 *
 * @package Thinkery
 */

/**
 * This file loads all the dependencies the Thinkery plugin.
 */

defined( 'ABSPATH' ) || exit;

define( 'THINKERY_VERSION', '0.1' );

require_once __DIR__ . '/vendor/autoload.php';

include __DIR__ . '/class-thinkery-admin.php';
include __DIR__ . '/class-thinkery-frontend.php';
include __DIR__ . '/class-thinkery-importer.php';
include __DIR__ . '/class-thinkery-rest.php';
include __DIR__ . '/class-thinkery-things.php';
include __DIR__ . '/class-thinkery-xml-parser.php';
include __DIR__ . '/class-thinkery.php';

add_action( 'plugins_loaded', array( 'Thinkery', 'init' ) );

add_action(
	'init',
	static function () {
		$app = new \ThinkeryApp\App();
		$app->init();
	},
	5
);

register_activation_hook(
	__FILE__,
	static function () {
		$app = new \ThinkeryApp\App();
		$app->init();
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
