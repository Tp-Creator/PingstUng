<?php
/**
 * My profile.
 *
 * @package PusPortal
 * @var array $args ctx.
 */

defined( 'ABSPATH' ) || exit;

$pus_user = $args['ctx']['user'];
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Min profil</h1>
		<p class="pus-lead">Dina uppgifter skickas med i ansökningar du gör.</p>
	</div>
</div>

<div class="pus-split pus-split--narrow">
	<div class="pus-split__main">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card">
			<input type="hidden" name="action" value="pus_profile">
			<?php wp_nonce_field( 'pus_profile' ); ?>
			<div class="pus-section">
				<div class="pus-profilehead">
					<span class="pus-avatar pus-avatar--lg" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_user->display_name ) ); ?></span>
					<div>
						<strong><?php echo esc_html( $pus_user->display_name ); ?></strong>
						<span class="pus-small"><?php echo esc_html( $args['ctx']['association']->name ); ?> · <?php echo $args['ctx']['is_admin'] ? 'Förenings-admin' : 'Medlem'; ?></span>
					</div>
				</div>
				<div class="pus-field">
					<label for="pus-name">Namn</label>
					<input id="pus-name" name="name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_user->display_name ); ?>" autocomplete="name">
				</div>
				<div class="pus-grid2">
					<div class="pus-field">
						<label for="pus-phone">Telefon</label>
						<input id="pus-phone" name="phone" type="tel" class="pus-input" value="<?php echo esc_attr( get_user_meta( $pus_user->ID, 'pus_phone', true ) ); ?>" autocomplete="tel">
					</div>
					<div class="pus-field">
						<label for="pus-role">Roll i föreningen</label>
						<input id="pus-role" name="role_title" type="text" class="pus-input" value="<?php echo esc_attr( get_user_meta( $pus_user->ID, 'pus_role_title', true ) ); ?>" placeholder="Till exempel kassör">
					</div>
				</div>
				<div class="pus-field">
					<label for="pus-email">Mejladress</label>
					<input id="pus-email" type="email" class="pus-input" value="<?php echo esc_attr( $pus_user->user_email ); ?>" disabled aria-describedby="pus-email-help">
					<span class="pus-help" id="pus-email-help">Du loggar in med mejladressen. Be föreningens admin eller styrelsen om du behöver byta den.</span>
				</div>
			</div>
			<div class="pus-form__actions">
				<button type="submit" class="pus-btn pus-btn--primary">Spara ändringar</button>
			</div>
		</form>
	</div>
</div>
