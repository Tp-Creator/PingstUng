<?php
/**
 * Centred layout for sign-in and the new-association request.
 *
 * @package PusPortal
 * @var array $args content, site.
 */

defined( 'ABSPATH' ) || exit;

$pus_site = ! empty( $args['site'] ); // Site header above (app mode).
?>
<div class="pus-app pus-app--auth<?php echo $pus_site ? ' pus-app--site' : ''; ?>">
	<div class="pus-auth">
		<?php if ( ! $pus_site ) : ?>
			<div class="pus-auth__brand"><?php echo PUS_Portal::render( 'partials/brand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<main class="pus-auth__main" id="pus-content">
			<?php echo PUS_Portal::notices(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered page content. ?>
		</main>
		<p class="pus-auth__foot"><a href="<?php echo esc_url( PUS_Portal::main_site_url() ); ?>">‹ Till Pingst Ung Stockholm</a></p>
	</div>
</div>
