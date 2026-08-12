<?php
/**
 * Thinkery app home.
 *
 * WpApp registers the root route against index.php during initialization.
 * Keep the shared listing implementation in things.php because tag routes use
 * the same view.
 *
 * @package Thinkery
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/things.php';
