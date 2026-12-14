<?php
/**
 * Centred layout for sign-in and the new-association request.
 *
 * @package PusPortal
 * @var array $args content.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="pus-app pus-app--auth">
	<div class="pus-auth">
		<div class="pus-auth__brand"><?php echo PUS_Portal::render( 'partials/brand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<main class="pus-auth__main" id="pus-content">
			<?php echo PUS_Portal::notices(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered page content. ?>
		</main>
		<p class="pus-auth__foot"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">‹ Till <?php echo esc_html( get_bloginfo( 'name' ) ); ?></a></p>
	</div>
</div>
