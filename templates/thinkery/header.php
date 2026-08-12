<?php
/**
 * The /thinkery/ header
 *
 * @package thinkery
 */

?><!DOCTYPE html>
<html <?php wp_app_language_attributes(); ?> class="no-js no-svg">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo wp_app_title( __( 'Thinkery', 'thinkery' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_app_title(). ?></title>
<?php wp_app_head(); ?>
</head>

<body class="thinkery-page">
	<?php wp_app_body_open(); ?>
	<div id="container">
		<header>
			<div id="logo">
				<a href="<?php echo esc_url( home_url( '/thinkery/' ) ); ?>" class="ir">thinkery.me</a>
			</div>
			<?php include __DIR__ . '/header/search.php'; ?>
			<?php include __DIR__ . '/header/bulkcontrols.php'; ?>
		</header>

		<div id="main">
			<?php
			include __DIR__ . '/header/sidebar.php';
