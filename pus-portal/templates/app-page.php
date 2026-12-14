<?php
/**
 * Page template for portal pages in app mode: a clean standalone page without the theme's
 * header and footer. The page content (editable in WordPress) is placed in the main column.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

$pus_key = PUS_Portal::current_key();

// Render the page content first so shortcodes can enqueue their assets before wp_head().
PUS_Portal::$in_template = true;
ob_start();
while ( have_posts() ) {
	the_post();
	the_content();
}
$pus_content = (string) ob_get_clean();
PUS_Portal::$in_template = false;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#f06e69">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php echo PUS_Portal::layout( $pus_key, $pus_content, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped templates. ?>
<?php wp_footer(); ?>
</body>
</html>
