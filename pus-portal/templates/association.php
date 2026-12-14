<?php
/**
 * Association settings (association admins only).
 *
 * @package PusPortal
 * @var array $args ctx, members.
 */

defined( 'ABSPATH' ) || exit;

$pus_assoc   = $args['ctx']['association'];
$pus_me      = $args['ctx']['user'];
$pus_admins  = PUS_Data::count_admins( $pus_assoc->id );
$pus_max     = PUS_Data::max_admins();
?>
<div class="pus-page-head"><h2>Föreningsinställningar</h2></div>

<div class="pus-card pus-card--narrow">
	<h3>Föreningen</h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
		<input type="hidden" name="action" value="pus_association">
		<?php wp_nonce_field( 'pus_association' ); ?>
		<p class="pus-field">
			<label for="pus-assoc-name">Föreningens namn</label>
			<input id="pus-assoc-name" name="name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_assoc->name ); ?>">
		</p>
		<p class="pus-field">
			<label for="pus-bank">Bankgiro/postgiro</label>
			<input id="pus-bank" name="bank_account" type="text" inputmode="numeric" class="pus-input" value="<?php echo esc_attr( $pus_assoc->bank_account ); ?>" data-original="<?php echo esc_attr( $pus_assoc->bank_account ); ?>">
			<span class="pus-help">Bidrag betalas ut hit. Vid ändring skickas ett varningsmejl till föreningens admins och styrelsen.</span>
		</p>
		<p><button type="submit" class="pus-btn">Spara</button></p>
	</form>
</div>

<div class="pus-card pus-card--flush">
	<div class="pus-card__pad"><h3>Medlemmar</h3></div>
	<table class="pus-table">
		<thead>
			<tr>
				<th scope="col">Namn</th>
				<th scope="col">Mejl</th>
				<th scope="col">Telefon</th>
				<th scope="col">Roll</th>
				<th scope="col">Behörighet</th>
				<th scope="col"><span class="screen-reader-text">Åtgärder</span></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $args['members'] as $pus_m ) : ?>
			<?php $pus_is_admin = PUS_Data::is_assoc_admin( $pus_m->ID ); ?>
			<tr>
				<td data-label="Namn"><?php echo esc_html( $pus_m->display_name ); ?><?php echo $pus_m->ID === $pus_me->ID ? ' <span class="pus-muted">(du)</span>' : ''; ?></td>
				<td data-label="Mejl"><a href="mailto:<?php echo esc_attr( $pus_m->user_email ); ?>"><?php echo esc_html( $pus_m->user_email ); ?></a></td>
				<td data-label="Telefon"><?php echo esc_html( get_user_meta( $pus_m->ID, 'pus_phone', true ) ); ?></td>
				<td data-label="Roll"><?php echo esc_html( get_user_meta( $pus_m->ID, 'pus_role_title', true ) ); ?></td>
				<td data-label="Behörighet"><?php echo $pus_is_admin ? 'Admin' : 'Medlem'; ?></td>
				<td class="pus-actions">
					<?php if ( $pus_is_admin && $pus_admins > 1 ) : ?>
						<?php echo PUS_Portal::render( 'member-action', array( 'user_id' => $pus_m->ID, 'do' => 'remove_admin', 'label' => 'Ta bort admin' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php elseif ( ! $pus_is_admin && $pus_admins < $pus_max ) : ?>
						<?php echo PUS_Portal::render( 'member-action', array( 'user_id' => $pus_m->ID, 'do' => 'make_admin', 'label' => 'Gör till admin' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
					<?php if ( ! ( $pus_is_admin && $pus_admins <= 1 ) ) : ?>
						<?php echo PUS_Portal::render( 'member-action', array( 'user_id' => $pus_m->ID, 'do' => 'remove', 'label' => 'Ta bort', 'confirm' => 'Ta bort ' . $pus_m->display_name . ' från föreningen?' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>

<div class="pus-card pus-card--narrow">
	<h3>Lägg till medlem</h3>
	<p class="pus-muted">Den nya medlemmen får ett mejl och loggar in med sin mejladress. Alla medlemmar ser föreningens ansökningar.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
		<input type="hidden" name="action" value="pus_add_member">
		<?php wp_nonce_field( 'pus_add_member' ); ?>
		<p class="pus-field">
			<label for="pus-m-name">Namn</label>
			<input id="pus-m-name" name="name" type="text" required class="pus-input">
		</p>
		<p class="pus-field">
			<label for="pus-m-email">Mejladress</label>
			<input id="pus-m-email" name="email" type="email" required class="pus-input">
		</p>
		<p class="pus-field">
			<label for="pus-m-phone">Telefon</label>
			<input id="pus-m-phone" name="phone" type="tel" class="pus-input">
		</p>
		<?php if ( $pus_admins < $pus_max ) : ?>
			<p class="pus-field pus-check">
				<input id="pus-m-admin" name="is_admin" type="checkbox" value="1">
				<label for="pus-m-admin">Gör till admin (högst <?php echo (int) $pus_max; ?> per förening)</label>
			</p>
		<?php endif; ?>
		<p><button type="submit" class="pus-btn">Lägg till</button></p>
	</form>
</div>
