<?php
/**
 * Association settings and members (association admins only).
 *
 * @package PusPortal
 * @var array $args ctx, members.
 */

defined( 'ABSPATH' ) || exit;

$pus_assoc  = $args['ctx']['association'];
$pus_me     = $args['ctx']['user'];
$pus_admins = PUS_Data::count_admins( $pus_assoc->id );
$pus_max    = PUS_Data::max_admins();
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Förening och medlemmar</h1>
		<p class="pus-lead">Föreningens uppgifter och vilka som har tillgång till portalen.</p>
	</div>
</div>

<section class="pus-card" aria-labelledby="pus-members-title">
	<div class="pus-card__head">
		<div>
			<h2 class="pus-h2" id="pus-members-title">Medlemmar <span class="pus-count"><?php echo count( $args['members'] ); ?></span></h2>
			<p class="pus-small">Alla medlemmar ser föreningens ansökningar. Högst <?php echo (int) $pus_max; ?> admins.</p>
		</div>
		<a class="pus-btn pus-btn--secondary" href="#pus-add-member"><?php PUS_Icons::e( 'plus' ); ?>Lägg till</a>
	</div>
	<ul class="pus-people">
		<?php foreach ( $args['members'] as $pus_m ) : ?>
			<?php
			$pus_is_admin = PUS_Data::is_assoc_admin( $pus_m->ID );
			$pus_phone    = (string) get_user_meta( $pus_m->ID, 'pus_phone', true );
			$pus_role     = (string) get_user_meta( $pus_m->ID, 'pus_role_title', true );
			$pus_actions  = array();
			if ( $pus_is_admin && $pus_admins > 1 ) {
				$pus_actions[] = array( 'remove_admin', 'Ta bort som admin', '' );
			} elseif ( ! $pus_is_admin && $pus_admins < $pus_max ) {
				$pus_actions[] = array( 'make_admin', 'Gör till admin', '' );
			}
			if ( ! ( $pus_is_admin && $pus_admins <= 1 ) ) {
				$pus_actions[] = array( 'remove', 'Ta bort från föreningen', 'Ta bort ' . $pus_m->display_name . ' från föreningen?' );
			}
			?>
			<li class="pus-person">
				<span class="pus-avatar" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_m->display_name ) ); ?></span>
				<span class="pus-person__text">
					<strong><?php echo esc_html( $pus_m->display_name ); ?><?php echo $pus_m->ID === $pus_me->ID ? ' <span class="pus-muted">(du)</span>' : ''; ?></strong>
					<span><?php echo esc_html( implode( ' · ', array_filter( array( $pus_m->user_email, $pus_phone, $pus_role ) ) ) ); ?></span>
				</span>
				<span class="pus-person__role"><?php echo $pus_is_admin ? '<span class="pus-chip pus-chip--accent">Admin</span>' : '<span class="pus-chip">Medlem</span>'; ?></span>
				<?php if ( $pus_actions ) : ?>
					<details class="pus-menu">
						<summary class="pus-iconbtn" aria-label="<?php echo esc_attr( 'Åtgärder för ' . $pus_m->display_name ); ?>"><?php PUS_Icons::e( 'more' ); ?></summary>
						<div class="pus-menu__panel">
							<?php foreach ( $pus_actions as $pus_a ) : ?>
								<?php
								echo PUS_Portal::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									'member-action',
									array(
										'user_id' => $pus_m->ID,
										'do'      => $pus_a[0],
										'label'   => $pus_a[1],
										'confirm' => $pus_a[2],
									)
								);
								?>
							<?php endforeach; ?>
						</div>
					</details>
				<?php else : ?>
					<span class="pus-iconbtn pus-iconbtn--placeholder" aria-hidden="true"></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>

<div class="pus-grid2 pus-grid2--top">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card" id="pus-add-member">
		<input type="hidden" name="action" value="pus_add_member">
		<?php wp_nonce_field( 'pus_add_member' ); ?>
		<div class="pus-section">
			<h2 class="pus-h2">Lägg till medlem</h2>
			<p class="pus-small">Personen får ett mejl och loggar in med sin mejladress.</p>
			<div class="pus-field">
				<label for="pus-m-name">Namn</label>
				<input id="pus-m-name" name="name" type="text" required class="pus-input" autocomplete="off">
			</div>
			<div class="pus-field">
				<label for="pus-m-email">Mejladress</label>
				<input id="pus-m-email" name="email" type="email" required class="pus-input" autocomplete="off">
			</div>
			<div class="pus-field">
				<label for="pus-m-phone">Telefon <span class="pus-optional">valfritt</span></label>
				<input id="pus-m-phone" name="phone" type="tel" class="pus-input" autocomplete="off">
			</div>
			<?php if ( $pus_admins < $pus_max ) : ?>
				<label class="pus-check" for="pus-m-admin">
					<input id="pus-m-admin" name="is_admin" type="checkbox" value="1">
					<span>Gör till admin (kan ändra föreningens uppgifter och medlemmar)</span>
				</label>
			<?php endif; ?>
		</div>
		<div class="pus-form__actions">
			<button type="submit" class="pus-btn pus-btn--primary">Lägg till medlem</button>
		</div>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card">
		<input type="hidden" name="action" value="pus_association">
		<?php wp_nonce_field( 'pus_association' ); ?>
		<div class="pus-section">
			<h2 class="pus-h2">Föreningens uppgifter</h2>
			<p class="pus-small">Visas i ansökningar och används vid utbetalning.</p>
			<div class="pus-field">
				<label for="pus-assoc-name">Föreningens namn</label>
				<input id="pus-assoc-name" name="name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_assoc->name ); ?>">
			</div>
			<div class="pus-field">
				<label for="pus-bank">Bankgiro/postgiro</label>
				<input id="pus-bank" name="bank_account" type="text" inputmode="numeric" class="pus-input" value="<?php echo esc_attr( $pus_assoc->bank_account ); ?>" data-original="<?php echo esc_attr( $pus_assoc->bank_account ); ?>" aria-describedby="pus-bank-help">
				<span class="pus-help" id="pus-bank-help"><?php PUS_Icons::e( 'shield' ); ?> Vid ändring får föreningens admins och styrelsen ett varningsmejl.</span>
			</div>
		</div>
		<div class="pus-form__actions">
			<button type="submit" class="pus-btn pus-btn--primary">Spara</button>
		</div>
	</form>
</div>
