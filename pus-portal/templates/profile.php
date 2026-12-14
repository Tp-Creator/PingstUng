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
<div class="pus-page-head"><h2>Min profil</h2></div>
<div class="pus-card pus-card--narrow">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
		<input type="hidden" name="action" value="pus_profile">
		<?php wp_nonce_field( 'pus_profile' ); ?>
		<p class="pus-field">
			<label for="pus-name">Namn</label>
			<input id="pus-name" name="name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_user->display_name ); ?>" autocomplete="name">
		</p>
		<p class="pus-field">
			<label for="pus-email">Mejladress</label>
			<input id="pus-email" type="email" class="pus-input" value="<?php echo esc_attr( $pus_user->user_email ); ?>" disabled>
			<span class="pus-help">Du loggar in med mejladressen. Be föreningens admin eller styrelsen om du behöver byta.</span>
		</p>
		<p class="pus-field">
			<label for="pus-phone">Telefon</label>
			<input id="pus-phone" name="phone" type="tel" class="pus-input" value="<?php echo esc_attr( get_user_meta( $pus_user->ID, 'pus_phone', true ) ); ?>" autocomplete="tel">
		</p>
		<p class="pus-field">
			<label for="pus-role">Roll i föreningen</label>
			<input id="pus-role" name="role_title" type="text" class="pus-input" value="<?php echo esc_attr( get_user_meta( $pus_user->ID, 'pus_role_title', true ) ); ?>" placeholder="Till exempel ungdomsledare eller kassör">
		</p>
		<p class="pus-muted">Behörighet i portalen: <?php echo $args['ctx']['is_admin'] ? 'Förenings-admin' : 'Medlem'; ?></p>
		<p><button type="submit" class="pus-btn">Spara</button></p>
	</form>
</div>
