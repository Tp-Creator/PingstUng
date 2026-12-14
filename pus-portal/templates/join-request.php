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
<div class="pus-card">
	<h2>Förfrågan om att använda portalen</h2>
	<?php if ( ! empty( $args['settings']['national_link'] ) ) : ?>
		<p>Läs om vad som krävs för att bilda en förening hos <a href="<?php echo esc_url( $args['settings']['national_link'] ); ?>" target="_blank" rel="noopener">Pingst ung</a>.</p>
	<?php endif; ?>
	<?php if ( $pus_missing ) : ?>
		<div class="pus-notice pus-notice--error" role="alert">Fyll i namn, en giltig mejladress och församling.</div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
		<input type="hidden" name="action" value="pus_join_request">
		<?php wp_nonce_field( 'pus_join_request' ); ?>
		<p class="pus-hp" aria-hidden="true"><label>Lämna tomt <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<p class="pus-field">
			<label for="pus-j-name">Ditt namn <span class="pus-req">*</span></label>
			<input id="pus-j-name" name="name" type="text" required class="pus-input" autocomplete="name">
		</p>
		<p class="pus-field">
			<label for="pus-j-email">Mejladress <span class="pus-req">*</span></label>
			<input id="pus-j-email" name="email" type="email" required class="pus-input" autocomplete="email">
		</p>
		<p class="pus-field">
			<label for="pus-j-phone">Telefon</label>
			<input id="pus-j-phone" name="phone" type="tel" class="pus-input" autocomplete="tel">
		</p>
		<p class="pus-field">
			<label for="pus-j-cong">Församling <span class="pus-req">*</span></label>
			<input id="pus-j-cong" name="congregation" type="text" required class="pus-input">
		</p>
		<p class="pus-field">
			<label for="pus-j-msg">Meddelande</label>
			<textarea id="pus-j-msg" name="message" rows="4" class="pus-input"></textarea>
		</p>
		<p><button type="submit" class="pus-btn">Skicka förfrågan</button></p>
	</form>
	<p class="pus-muted">Har föreningen redan ett konto? <a href="<?php echo esc_url( PUS_Portal::page_url( 'login' ) ); ?>">Logga in</a></p>
</div>
