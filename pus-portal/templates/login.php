<?php
/**
 * Login: step 1 e-mail, step 2 code.
 *
 * @package PusPortal
 * @var array $args step, email, dev_code.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="pus-card pus-login">
	<h2>Logga in</h2>
	<?php if ( 'code' === $args['step'] ) : ?>
		<p>Om <strong><?php echo esc_html( $args['email'] ); ?></strong> finns hos oss har vi skickat en sexsiffrig kod dit. Koden gäller i 10 minuter.</p>
		<?php if ( $args['dev_code'] ) : ?>
			<p class="pus-devcode">Testläge (bara lokalt): koden är <strong><?php echo esc_html( $args['dev_code'] ); ?></strong></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
			<input type="hidden" name="action" value="pus_verify_code">
			<input type="hidden" name="email" value="<?php echo esc_attr( $args['email'] ); ?>">
			<?php wp_nonce_field( 'pus_verify_code' ); ?>
			<p class="pus-field">
				<label for="pus-code">Kod</label>
				<input id="pus-code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required autofocus class="pus-input pus-input--code">
			</p>
			<p><button type="submit" class="pus-btn">Logga in</button></p>
		</form>
		<p class="pus-muted"><a href="<?php echo esc_url( PUS_Portal::page_url( 'login' ) ); ?>">Fick du ingen kod? Försök igen</a></p>
	<?php else : ?>
		<p>Ange din mejladress så skickar vi en engångskod. Du behöver inget lösenord.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
			<input type="hidden" name="action" value="pus_request_code">
			<?php wp_nonce_field( 'pus_request_code' ); ?>
			<p class="pus-field">
				<label for="pus-email">Mejladress</label>
				<input id="pus-email" name="email" type="email" autocomplete="email" required autofocus class="pus-input" value="<?php echo esc_attr( $args['email'] ); ?>">
			</p>
			<p><button type="submit" class="pus-btn">Skicka kod</button></p>
		</form>
		<p class="pus-muted">Ny förening? <a href="<?php echo esc_url( PUS_Portal::page_url( 'join' ) ); ?>">Skicka en förfrågan</a></p>
	<?php endif; ?>
</div>
