<?php
/**
 * Board: one association with its details, members and applications.
 *
 * @package PusPortal
 * @var array $args association, members, apps, stats, max_admins.
 */

defined( 'ABSPATH' ) || exit;

$pus_a      = $args['association'];
$pus_stats  = $args['stats'];
$pus_admins = PUS_Data::count_admins( $pus_a->id );
$pus_max    = $args['max_admins'];
?>
<a class="pus-backlink" href="<?php echo esc_url( PUS_Board::url( 'foreningar' ) ); ?>"><?php PUS_Icons::e( 'arrow-left' ); ?>Föreningar</a>

<div class="pus-pagehead">
	<div class="pus-pagehead__title">
		<span class="pus-avatar pus-avatar--org pus-avatar--xl" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_a->name ) ); ?></span>
		<div>
			<p class="pus-eyebrow">Förening<?php echo ! empty( $pus_a->created_at ) ? esc_html( ' · sedan ' . PUS_Data::format_date( $pus_a->created_at ) ) : ''; ?></p>
			<h1 class="pus-h1"><?php echo esc_html( $pus_a->name ); ?></h1>
		</div>
	</div>
</div>

<div class="pus-stats pus-stats--3">
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'inbox' ); ?></span>
		<span class="pus-stat__label">Aktiva ansökningar</span>
		<strong class="pus-stat__value"><?php echo (int) $pus_stats['active']; ?></strong>
	</div>
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'coins' ); ?></span>
		<span class="pus-stat__label">Godkänt, ej utbetalt</span>
		<strong class="pus-stat__value"><?php echo esc_html( PUS_Data::format_amount( $pus_stats['approved'] ) ); ?></strong>
	</div>
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'wallet' ); ?></span>
		<span class="pus-stat__label">Utbetalt <?php echo esc_html( gmdate( 'Y' ) ); ?></span>
		<strong class="pus-stat__value"><?php echo esc_html( PUS_Data::format_amount( $pus_stats['paid_year'] ) ); ?></strong>
	</div>
</div>

<div class="pus-split pus-split--board">
	<div class="pus-split__main">
		<section class="pus-card" aria-labelledby="pus-fa-title">
			<div class="pus-card__head">
				<h2 class="pus-h2" id="pus-fa-title">Ansökningar <span class="pus-count"><?php echo count( $args['apps'] ); ?></span></h2>
			</div>
			<?php if ( $args['apps'] ) : ?>
				<?php
				echo PUS_Portal::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'board/app-list',
					array(
						'apps'       => $args['apps'],
						'names'      => array( (int) $pus_a->id => $pus_a->name ),
						'hide_assoc' => true,
					)
				);
				?>
			<?php else : ?>
				<div class="pus-empty pus-empty--inline">
					<?php PUS_Icons::e( 'inbox', 'pus-empty__icon' ); ?>
					<h3>Inga ansökningar än</h3>
				</div>
			<?php endif; ?>
		</section>

		<section class="pus-card" aria-labelledby="pus-fm-title">
			<div class="pus-card__head">
				<div>
					<h2 class="pus-h2" id="pus-fm-title">Medlemmar <span class="pus-count"><?php echo count( $args['members'] ); ?></span></h2>
					<p class="pus-small">Högst <?php echo (int) $pus_max; ?> admins. Föreningens admin kan också lägga till medlemmar själv.</p>
				</div>
			</div>
			<ul class="pus-people">
				<?php foreach ( $args['members'] as $pus_m ) : ?>
					<?php
					$pus_is_admin = PUS_Data::is_assoc_admin( $pus_m->ID );
					$pus_phone    = (string) get_user_meta( $pus_m->ID, 'pus_phone', true );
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
							<strong><?php echo esc_html( $pus_m->display_name ); ?></strong>
							<span><a href="mailto:<?php echo esc_attr( $pus_m->user_email ); ?>"><?php echo esc_html( $pus_m->user_email ); ?></a><?php echo $pus_phone ? esc_html( ' · ' . $pus_phone ) : ''; ?></span>
						</span>
						<span class="pus-person__role"><?php echo $pus_is_admin ? '<span class="pus-chip pus-chip--accent">Admin</span>' : '<span class="pus-chip">Medlem</span>'; ?></span>
						<?php if ( $pus_actions ) : ?>
							<details class="pus-menu">
								<summary class="pus-iconbtn" aria-label="<?php echo esc_attr( 'Åtgärder för ' . $pus_m->display_name ); ?>"><?php PUS_Icons::e( 'more' ); ?></summary>
								<div class="pus-menu__panel">
									<?php foreach ( $pus_actions as $pus_act ) : ?>
										<?php
										echo PUS_Portal::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
											'member-action',
											array(
												'action'         => 'pus_admin_member_action',
												'association_id' => $pus_a->id,
												'user_id'        => $pus_m->ID,
												'do'             => $pus_act[0],
												'label'          => $pus_act[1],
												'confirm'        => $pus_act[2],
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
			<details class="pus-addrow">
				<summary class="pus-btn pus-btn--secondary"><?php PUS_Icons::e( 'plus' ); ?>Lägg till medlem</summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form" data-pus-validate>
					<input type="hidden" name="action" value="pus_admin_member_add">
					<input type="hidden" name="association_id" value="<?php echo (int) $pus_a->id; ?>">
					<?php wp_nonce_field( 'pus_admin_member_add' ); ?>
					<div class="pus-grid2">
						<div class="pus-field">
							<label for="pus-bm-name">Namn</label>
							<input id="pus-bm-name" name="name" type="text" required class="pus-input" autocomplete="off">
						</div>
						<div class="pus-field">
							<label for="pus-bm-email">Mejladress</label>
							<input id="pus-bm-email" name="email" type="email" required class="pus-input" autocomplete="off">
						</div>
						<div class="pus-field">
							<label for="pus-bm-phone">Telefon <span class="pus-optional">valfritt</span></label>
							<input id="pus-bm-phone" name="phone" type="tel" class="pus-input" autocomplete="off">
						</div>
					</div>
					<?php if ( $pus_admins < $pus_max ) : ?>
						<label class="pus-check" for="pus-bm-admin">
							<input id="pus-bm-admin" name="is_admin" type="checkbox" value="1">
							<span>Gör till admin</span>
						</label>
					<?php endif; ?>
					<label class="pus-check" for="pus-bm-notify">
						<input id="pus-bm-notify" name="notify" type="checkbox" value="1" checked>
						<span>Skicka välkomstmejl</span>
					</label>
					<div class="pus-form__actions">
						<button type="submit" class="pus-btn pus-btn--primary">Lägg till</button>
					</div>
				</form>
			</details>
		</section>
	</div>

	<aside class="pus-split__side">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card pus-card--pad">
			<input type="hidden" name="action" value="pus_admin_assoc_save">
			<input type="hidden" name="association_id" value="<?php echo (int) $pus_a->id; ?>">
			<?php wp_nonce_field( 'pus_admin_assoc_save' ); ?>
			<h2 class="pus-h3">Uppgifter</h2>
			<div class="pus-field">
				<label for="pus-ba-name">Namn</label>
				<input id="pus-ba-name" name="name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_a->name ); ?>">
			</div>
			<div class="pus-field">
				<label for="pus-bank">Bankgiro/postgiro</label>
				<input id="pus-bank" name="bank_account" type="text" inputmode="numeric" class="pus-input pus-mono" value="<?php echo esc_attr( $pus_a->bank_account ); ?>" data-original="<?php echo esc_attr( $pus_a->bank_account ); ?>">
				<span class="pus-help"><?php PUS_Icons::e( 'shield' ); ?> Vid ändring får föreningens admins och styrelsen ett varningsmejl.</span>
			</div>
			<button type="submit" class="pus-btn pus-btn--secondary pus-btn--block">Spara uppgifter</button>
		</form>
	</aside>
</div>
