<?php
/**
 * Sign in: step 1 e-mail, step 2 code. In test mode the code and demo accounts are shown.
 *
 * @package PusPortal
 * @var array $args step, email, dev_code, demo.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="pus-card pus-authcard">
	<?php if ( 'code' === $args['step'] ) : ?>
		<span class="pus-authcard__icon"><?php PUS_Icons::e( 'mail' ); ?></span>
		<h1 class="pus-h1">Kolla din mejl</h1>
		<p class="pus-lead">Om <strong><?php echo esc_html( $args['email'] ); ?></strong> finns hos oss har vi skickat en sexsiffrig kod dit. Den gäller i 10 minuter.</p>

		<?php if ( $args['dev_code'] ) : ?>
			<div class="pus-devbox"><span class="pus-devbox__label">Testläge</span>Koden är <strong><?php echo esc_html( $args['dev_code'] ); ?></strong></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
			<input type="hidden" name="action" value="pus_verify_code">
			<input type="hidden" name="email" value="<?php echo esc_attr( $args['email'] ); ?>">
			<?php wp_nonce_field( 'pus_verify_code' ); ?>
			<div class="pus-field">
				<label for="pus-code">Kod</label>
				<input id="pus-code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required autofocus class="pus-input pus-input--code" placeholder="000000" value="<?php echo esc_attr( $args['dev_code'] ); ?>">
			</div>
			<button type="submit" class="pus-btn pus-btn--primary pus-btn--block pus-btn--lg">Logga in</button>
		</form>
		<p class="pus-authcard__alt"><a href="<?php echo esc_url( PUS_Portal::page_url( 'login' ) ); ?>">Använd en annan adress eller skicka ny kod</a></p>
	<?php else : ?>
		<h1 class="pus-h1">Logga in</h1>
		<p class="pus-lead">Ange din mejladress så skickar vi en engångskod. Inget lösenord behövs.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
			<input type="hidden" name="action" value="pus_request_code">
			<?php wp_nonce_field( 'pus_request_code' ); ?>
			<div class="pus-field">
				<label for="pus-email">Mejladress</label>
				<input id="pus-email" name="email" type="email" autocomplete="email" required autofocus class="pus-input pus-input--lg" value="<?php echo esc_attr( $args['email'] ); ?>" placeholder="namn@exempel.se">
			</div>
			<button type="submit" class="pus-btn pus-btn--primary pus-btn--block pus-btn--lg">Skicka kod</button>
		</form>

		<?php if ( $args['demo'] ) : ?>
			<div class="pus-devbox pus-devbox--list">
				<span class="pus-devbox__label">Testläge</span>
				<p>Logga in som ett testkonto:</p>
				<?php foreach ( $args['demo'] as $pus_demo ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="pus_request_code">
						<input type="hidden" name="email" value="<?php echo esc_attr( $pus_demo['email'] ); ?>">
						<?php wp_nonce_field( 'pus_request_code' ); ?>
						<button type="submit" class="pus-demo-account">
							<span class="pus-avatar" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_demo['name'] ) ); ?></span>
							<span><strong><?php echo esc_html( $pus_demo['name'] ); ?></strong><span><?php echo esc_html( $pus_demo['role'] ); ?></span></span>
							<?php PUS_Icons::e( 'chevron' ); ?>
						</button>
					</form>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<p class="pus-authcard__alt">Ny förening? <a href="<?php echo esc_url( PUS_Portal::page_url( 'join' ) ); ?>">Skicka en förfrågan</a></p>
	<?php endif; ?>
</div>
