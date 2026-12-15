<?php
/**
 * Board: one application with the decision panel, internal notes and payout details.
 *
 * @package PusPortal
 * @var array $args ctx, app, association, applicant, history, attachments.
 */

defined( 'ABSPATH' ) || exit;

$pus_app    = $args['app'];
$pus_assoc  = $args['association'];
$pus_user   = $args['applicant'];
$pus_st     = $pus_app->status;
$pus_data   = $pus_app->data;
$pus_fields = isset( $pus_data['fields'] ) && is_array( $pus_data['fields'] ) ? $pus_data['fields'] : array();
$pus_snap   = isset( $pus_data['snapshot'] ) && is_array( $pus_data['snapshot'] ) ? $pus_data['snapshot'] : array();
$pus_title  = $pus_app->title ? $pus_app->title : 'Ansökan #' . $pus_app->id;

// Bank account at submission vs. now: a change is worth a second look before paying.
$pus_bank_then = '';
foreach ( $pus_snap as $pus_row ) {
	if ( isset( $pus_row['label'], $pus_row['value'] ) && false !== stripos( (string) $pus_row['label'], 'giro' ) ) {
		$pus_bank_then = (string) $pus_row['value'];
	}
}
$pus_bank_now     = $pus_assoc ? (string) $pus_assoc->bank_account : '';
$pus_bank_changed = '' !== $pus_bank_then && '' !== $pus_bank_now && $pus_bank_then !== $pus_bank_now;

// Decision options: status => [label, description, icon].
$pus_options = array(
	PUS_Statuses::APPROVED   => array( 'Godkänn', 'Föreningen får bidraget och ni betalar ut det.', 'check' ),
	PUS_Statuses::SUPPLEMENT => array( 'Begär komplettering', 'Be föreningen om mer information.', 'message' ),
	PUS_Statuses::REJECTED   => array( 'Avslå', 'Ansökan avslås med en kort motivering.', 'x' ),
	PUS_Statuses::PAID       => array( 'Markera som betald', 'Pengarna är skickade till föreningen.', 'wallet' ),
	PUS_Statuses::REVIEW     => array( 'Tillbaka till granskning', 'Ångra beslutet och granska ansökan igen.', 'clock' ),
);
switch ( $pus_st ) {
	case PUS_Statuses::APPROVED:
		$pus_primary = array( PUS_Statuses::PAID );
		break;
	case PUS_Statuses::PAID:
	case PUS_Statuses::REJECTED:
		$pus_primary = array();
		break;
	default:
		$pus_primary = array( PUS_Statuses::APPROVED, PUS_Statuses::SUPPLEMENT, PUS_Statuses::REJECTED );
}
$pus_more = array_diff( array_keys( $pus_options ), $pus_primary, array( $pus_st ) );
if ( PUS_Statuses::SUBMITTED === $pus_st ) {
	$pus_more = array_diff( $pus_more, array( PUS_Statuses::REVIEW ) );
}
$pus_decided = array(
	PUS_Statuses::PAID     => 'Bidraget är utbetalt.',
	PUS_Statuses::REJECTED => 'Ansökan har fått avslag.',
);
?>
<a class="pus-backlink" href="<?php echo esc_url( PUS_Board::url( 'ansokningar', array( 'flik' => PUS_Board::group( $pus_st ) ) ) ); ?>"><?php PUS_Icons::e( 'arrow-left' ); ?>Ansökningar</a>

<div class="pus-pagehead">
	<div class="pus-pagehead__title">
		<span class="pus-tile pus-tile--lg" aria-hidden="true"><?php PUS_Icons::e( PUS_Icons::for_type( $pus_app->type_id ) ); ?></span>
		<div>
			<p class="pus-eyebrow"><?php echo esc_html( PUS_Types::name( $pus_app->type_id ) . ' · Ansökan #' . $pus_app->id ); ?></p>
			<h1 class="pus-h1"><?php echo esc_html( $pus_title ); ?></h1>
			<?php if ( $pus_assoc ) : ?>
				<p class="pus-pagehead__sub"><a href="<?php echo esc_url( PUS_Board::url( 'forening', array( 'id' => $pus_assoc->id ) ) ); ?>"><?php PUS_Icons::e( 'users' ); ?><?php echo esc_html( $pus_assoc->name ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
	<div class="pus-pagehead__aside">
		<?php echo PUS_Portal::badge( $pus_st, 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $pus_app->archived ) : ?>
			<span class="pus-chip"><?php PUS_Icons::e( 'archive' ); ?>Arkiverad av föreningen</span>
		<?php endif; ?>
	</div>
</div>

<div class="pus-split pus-split--board">
	<div class="pus-split__main">
		<section class="pus-card pus-decide" id="beslut" aria-labelledby="pus-decide-title">
			<div class="pus-card__head">
				<div>
					<h2 class="pus-h2" id="pus-decide-title"><?php echo $pus_primary ? 'Beslut' : 'Beslut fattat'; ?></h2>
					<p class="pus-small">
						<?php
						if ( isset( $pus_decided[ $pus_st ] ) ) {
							echo esc_html( $pus_decided[ $pus_st ] );
						} elseif ( PUS_Statuses::APPROVED === $pus_st ) {
							echo esc_html( 'Godkänd. Markera som betald när pengarna är skickade.' );
						} elseif ( PUS_Statuses::SUPPLEMENT === $pus_st ) {
							echo esc_html( 'Väntar på komplettering från föreningen. Ni kan ändå fatta beslut.' );
						} else {
							echo esc_html( 'Välj vad som ska hända med ansökan.' );
						}
						?>
					</p>
				</div>
			</div>

			<?php if ( $pus_app->status_message && in_array( $pus_st, array( PUS_Statuses::SUPPLEMENT, PUS_Statuses::REJECTED, PUS_Statuses::APPROVED, PUS_Statuses::PAID ), true ) ) : ?>
				<div class="pus-decide__current">
					<span class="pus-eyebrow">Senaste meddelande till föreningen</span>
					<blockquote class="pus-quote"><?php echo nl2br( esc_html( $pus_app->status_message ) ); ?></blockquote>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-decide__form" data-pus-decide>
				<input type="hidden" name="action" value="pus_admin_status">
				<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
				<?php wp_nonce_field( 'pus_admin_status' ); ?>

				<?php if ( $pus_primary ) : ?>
					<fieldset class="pus-choices">
						<legend class="screen-reader-text">Beslut</legend>
						<?php foreach ( $pus_primary as $pus_key ) : ?>
							<label class="pus-choice pus-choice--<?php echo esc_attr( $pus_key ); ?>">
								<input type="radio" name="status" value="<?php echo esc_attr( $pus_key ); ?>" required>
								<span class="pus-choice__icon"><?php PUS_Icons::e( $pus_options[ $pus_key ][2] ); ?></span>
								<span class="pus-choice__text">
									<strong><?php echo esc_html( $pus_options[ $pus_key ][0] ); ?></strong>
									<span><?php echo esc_html( $pus_options[ $pus_key ][1] ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</fieldset>
				<?php endif; ?>

				<?php if ( $pus_more ) : ?>
					<details class="pus-decide__more">
						<summary><?php PUS_Icons::e( 'chevron' ); ?><?php echo $pus_primary ? 'Fler alternativ' : 'Ändra beslut'; ?></summary>
						<fieldset class="pus-choices pus-choices--compact">
							<legend class="screen-reader-text">Fler alternativ</legend>
							<?php foreach ( $pus_more as $pus_key ) : ?>
								<label class="pus-choice pus-choice--<?php echo esc_attr( $pus_key ); ?>">
									<input type="radio" name="status" value="<?php echo esc_attr( $pus_key ); ?>" required>
									<span class="pus-choice__icon"><?php PUS_Icons::e( $pus_options[ $pus_key ][2] ); ?></span>
									<span class="pus-choice__text">
										<strong><?php echo esc_html( $pus_options[ $pus_key ][0] ); ?></strong>
										<span><?php echo esc_html( $pus_options[ $pus_key ][1] ); ?></span>
									</span>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</details>
				<?php endif; ?>

				<div class="pus-decide__details">
					<div class="pus-field">
						<label for="pus-decide-msg">Meddelande till föreningen <span class="pus-decide__req">krävs</span><span class="pus-optional pus-decide__opt">valfritt</span></label>
						<textarea id="pus-decide-msg" name="message" rows="4" class="pus-input" placeholder="Till exempel vad som saknas, en motivering eller en hälsning"></textarea>
						<span class="pus-help">Visas för föreningen i portalen och i mejlet.</span>
					</div>
					<label class="pus-check" for="pus-decide-notify">
						<input id="pus-decide-notify" type="checkbox" name="notify" value="1" checked>
						<span>Mejla föreningen om beslutet</span>
					</label>
					<div class="pus-form__actions">
						<button type="submit" class="pus-btn pus-btn--primary">Spara beslut</button>
					</div>
				</div>
			</form>
		</section>

		<section class="pus-card">
			<div class="pus-card__head"><h2 class="pus-h2">Ansökan</h2></div>
			<dl class="pus-details">
				<?php foreach ( $pus_fields as $pus_row ) : ?>
					<?php
					if ( ! isset( $pus_row['label'], $pus_row['value'] ) || '' === (string) $pus_row['value'] ) {
						continue;
					}
					?>
					<div>
						<dt><?php echo esc_html( $pus_row['label'] ); ?></dt>
						<dd><?php echo nl2br( esc_html( (string) $pus_row['value'] ) ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</section>

		<section class="pus-card" id="historik">
			<div class="pus-card__head">
				<div>
					<h2 class="pus-h2">Historik och anteckningar</h2>
					<p class="pus-small">Interna anteckningar syns bara för styrelsen.</p>
				</div>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-note-form">
				<input type="hidden" name="action" value="pus_board_note">
				<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
				<?php wp_nonce_field( 'pus_board_note' ); ?>
				<label class="screen-reader-text" for="pus-note">Intern anteckning</label>
				<textarea id="pus-note" name="note" rows="2" class="pus-input" placeholder="Skriv en intern anteckning, till exempel vad ni sa på mötet" required></textarea>
				<button type="submit" class="pus-btn pus-btn--secondary"><?php PUS_Icons::e( 'message' ); ?>Spara anteckning</button>
			</form>
			<ol class="pus-timeline">
				<?php foreach ( array_reverse( $args['history'] ) as $pus_h ) : ?>
					<?php
					$pus_who  = $pus_h->user_id ? get_userdata( $pus_h->user_id ) : null;
					$pus_kind = 'status' === $pus_h->event ? 'status-' . $pus_h->status : $pus_h->event;
					?>
					<li class="pus-timeline__item pus-timeline__item--<?php echo esc_attr( $pus_kind ); ?>">
						<span class="pus-timeline__dot" aria-hidden="true"></span>
						<div class="pus-timeline__body">
							<p class="pus-timeline__what">
								<?php echo esc_html( PUS_Data::history_label( $pus_h ) ); ?>
								<?php if ( 'note' === $pus_h->event ) : ?>
									<span class="pus-chip pus-chip--sm"><?php PUS_Icons::e( 'shield' ); ?>Bara styrelsen</span>
								<?php endif; ?>
							</p>
							<p class="pus-timeline__meta"><?php echo esc_html( PUS_Data::format_date( $pus_h->created_at, true ) . ( $pus_who ? ' · ' . $pus_who->display_name : '' ) ); ?></p>
							<?php if ( $pus_h->message ) : ?>
								<p class="pus-timeline__msg"><?php echo nl2br( esc_html( $pus_h->message ) ); ?></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	</div>

	<aside class="pus-split__side">
		<section class="pus-card pus-card--pad">
			<p class="pus-eyebrow">Sökt belopp</p>
			<p class="pus-bignum"><?php echo esc_html( PUS_Data::format_amount( $pus_app->amount ) ); ?></p>
			<dl class="pus-meta">
				<div><dt>Förening</dt><dd><?php echo $pus_assoc ? '<a href="' . esc_url( PUS_Board::url( 'forening', array( 'id' => $pus_assoc->id ) ) ) . '">' . esc_html( $pus_assoc->name ) . '</a>' : '–'; ?></dd></div>
				<div><dt>Sökande</dt><dd><?php echo esc_html( $pus_app->applicant_name ); ?><?php echo $pus_user ? '<br><a href="mailto:' . esc_attr( $pus_user->user_email ) . '">' . esc_html( $pus_user->user_email ) . '</a>' : ''; ?></dd></div>
				<div><dt>Typ</dt><dd><?php echo esc_html( PUS_Types::name( $pus_app->type_id ) ); ?></dd></div>
				<div><dt>Inskickad</dt><dd><?php echo esc_html( PUS_Data::format_date( $pus_app->created_at, true ) ); ?></dd></div>
				<div><dt>Uppdaterad</dt><dd><?php echo esc_html( PUS_Data::format_date( $pus_app->updated_at, true ) ); ?></dd></div>
			</dl>
		</section>

		<section class="pus-card pus-card--pad<?php echo $pus_bank_changed ? ' pus-card--warn' : ''; ?>">
			<h2 class="pus-h3">Utbetalning</h2>
			<dl class="pus-meta">
				<div><dt>Bankgiro/postgiro</dt><dd class="pus-mono"><?php echo esc_html( '' !== $pus_bank_now ? $pus_bank_now : 'Saknas' ); ?></dd></div>
				<?php if ( $pus_bank_changed ) : ?>
					<div><dt>Vid ansökan</dt><dd class="pus-mono"><?php echo esc_html( $pus_bank_then ); ?></dd></div>
				<?php endif; ?>
			</dl>
			<?php if ( $pus_bank_changed ) : ?>
				<p class="pus-inline-warning"><?php PUS_Icons::e( 'alert' ); ?>Bankgirot har ändrats sedan ansökan skickades. Stäm av med föreningen innan ni betalar.</p>
			<?php endif; ?>
		</section>

		<section class="pus-card pus-card--pad">
			<h2 class="pus-h3">Bilagor <span class="pus-count"><?php echo count( $args['attachments'] ); ?></span></h2>
			<?php if ( ! $args['attachments'] ) : ?>
				<p class="pus-small">Inga bilagor.</p>
			<?php else : ?>
				<ul class="pus-files">
					<?php foreach ( $args['attachments'] as $pus_att ) : ?>
						<li>
							<a href="<?php echo esc_url( PUS_Files::download_url( $pus_att->id ) ); ?>">
								<span class="pus-files__icon"><?php PUS_Icons::e( 'file' ); ?></span>
								<span class="pus-files__text">
									<strong><?php echo esc_html( $pus_att->original_name ); ?></strong>
									<span><?php echo esc_html( size_format( $pus_att->size ) . ' · ' . PUS_Data::format_date( $pus_att->created_at ) ); ?></span>
								</span>
								<span class="pus-files__dl"><?php PUS_Icons::e( 'download' ); ?><span class="screen-reader-text">Ladda ner</span></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>

		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<section class="pus-card pus-card--pad pus-card--muted">
				<h2 class="pus-h3">Radera ansökan</h2>
				<p class="pus-small">Tar bort ansökan, historik och bilagor för gott. Används bara för test eller dubbletter.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="Radera ansökan för gott? Det går inte att ångra.">
					<input type="hidden" name="action" value="pus_admin_delete">
					<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
					<?php wp_nonce_field( 'pus_admin_delete' ); ?>
					<button type="submit" class="pus-btn pus-btn--danger pus-btn--block"><?php PUS_Icons::e( 'x' ); ?>Radera</button>
				</form>
			</section>
		<?php endif; ?>
	</aside>
</div>
