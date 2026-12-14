<?php
/**
 * Public request form for new associations.
 *
 * @package PusPortal
 * @var array $args settings.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
$pus_missing = isset( $_GET['pus_err'] );
?>
<div class="pus-card pus-authcard pus-authcard--wide">
	<span class="pus-authcard__icon"><?php PUS_Icons::e( 'users' ); ?></span>
	<h1 class="pus-h1">Ny förening</h1>
	<p class="pus-lead">Vill er förening kunna söka bidrag hos Pingst Ung Stockholm? Skicka en förfrågan så hör styrelsen av sig.</p>
	<?php if ( ! empty( $args['settings']['national_link'] ) ) : ?>
		<p class="pus-small">Läs om vad som krävs för att bilda en förening hos <a href="<?php echo esc_url( $args['settings']['national_link'] ); ?>" target="_blank" rel="noopener">Pingst ung</a>.</p>
	<?php endif; ?>
	<?php if ( $pus_missing ) : ?>
		<div class="pus-alert pus-alert--error" role="alert"><?php PUS_Icons::e( 'alert' ); ?><span>Fyll i namn, en giltig mejladress och församling.</span></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
		<input type="hidden" name="action" value="pus_join_request">
		<?php wp_nonce_field( 'pus_join_request' ); ?>
		<p class="pus-hp" aria-hidden="true"><label>Lämna tomt <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<div class="pus-grid2">
			<div class="pus-field">
				<label for="pus-j-name">Ditt namn</label>
				<input id="pus-j-name" name="name" type="text" required class="pus-input" autocomplete="name">
			</div>
			<div class="pus-field">
				<label for="pus-j-cong">Församling</label>
				<input id="pus-j-cong" name="congregation" type="text" required class="pus-input">
			</div>
			<div class="pus-field">
				<label for="pus-j-email">Mejladress</label>
				<input id="pus-j-email" name="email" type="email" required class="pus-input" autocomplete="email">
			</div>
			<div class="pus-field">
				<label for="pus-j-phone">Telefon <span class="pus-optional">valfritt</span></label>
				<input id="pus-j-phone" name="phone" type="tel" class="pus-input" autocomplete="tel">
			</div>
		</div>
		<div class="pus-field">
			<label for="pus-j-msg">Meddelande <span class="pus-optional">valfritt</span></label>
			<textarea id="pus-j-msg" name="message" rows="4" class="pus-input"></textarea>
		</div>
		<button type="submit" class="pus-btn pus-btn--primary pus-btn--block pus-btn--lg">Skicka förfrågan</button>
	</form>
	<p class="pus-authcard__alt">Har föreningen redan ett konto? <a href="<?php echo esc_url( PUS_Portal::page_url( 'login' ) ); ?>">Logga in</a></p>
</div>
