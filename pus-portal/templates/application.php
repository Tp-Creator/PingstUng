<?php
/**
 * Application detail.
 *
 * @package PusPortal
 * @var array $args ctx, app, history, attachments.
 */

defined( 'ABSPATH' ) || exit;

$pus_app    = $args['app'];
$pus_data   = $pus_app->data;
$pus_st     = $pus_app->status;
$pus_fields = isset( $pus_data['fields'] ) && is_array( $pus_data['fields'] ) ? $pus_data['fields'] : array();
$pus_snap   = isset( $pus_data['snapshot'] ) && is_array( $pus_data['snapshot'] ) ? $pus_data['snapshot'] : array();
$pus_title  = $pus_app->title ? $pus_app->title : 'Ansökan #' . $pus_app->id;

// Progress: Inskickad → Granskning → Beslut → Utbetalt.
$pus_steps = array(
	array( 'Inskickad', 'done' ),
	array( 'Granskning', 'todo' ),
	array( 'Beslut', 'todo' ),
	array( 'Utbetalt', 'todo' ),
);
switch ( $pus_st ) {
	case PUS_Statuses::SUBMITTED:
	case PUS_Statuses::REVIEW:
		$pus_steps[1][1] = 'current';
		break;
	case PUS_Statuses::SUPPLEMENT:
		$pus_steps[1] = array( 'Komplettering', 'warn' );
		break;
	case PUS_Statuses::APPROVED:
		$pus_steps[1][1] = 'done';
		$pus_steps[2]    = array( 'Godkänd', 'done' );
		$pus_steps[3][1] = 'current';
		break;
	case PUS_Statuses::PAID:
		$pus_steps[1][1] = 'done';
		$pus_steps[2]    = array( 'Godkänd', 'done' );
		$pus_steps[3][1] = 'done';
		break;
	case PUS_Statuses::REJECTED:
		$pus_steps[1][1] = 'done';
		$pus_steps[2]    = array( 'Avslag', 'stop' );
		$pus_steps[3][1] = 'skip';
		break;
}
$pus_message_title = array(
	PUS_Statuses::SUPPLEMENT => 'Det här saknas',
	PUS_Statuses::REJECTED   => 'Motivering',
	PUS_Statuses::APPROVED   => 'Meddelande från styrelsen',
	PUS_Statuses::PAID       => 'Meddelande från styrelsen',
);
$pus_can_archive = ! $pus_app->archived && in_array( $pus_st, PUS_Statuses::archivable(), true );
?>
<a class="pus-backlink" href="<?php echo esc_url( PUS_Portal::page_url( $pus_app->archived ? 'archive' : 'dashboard' ) ); ?>"><?php PUS_Icons::e( 'arrow-left' ); ?><?php echo $pus_app->archived ? 'Arkiv' : 'Översikt'; ?></a>

<div class="pus-pagehead">
	<div class="pus-pagehead__title">
		<span class="pus-tile pus-tile--lg" aria-hidden="true"><?php PUS_Icons::e( PUS_Icons::for_type( $pus_app->type_id ) ); ?></span>
		<div>
			<p class="pus-eyebrow"><?php echo esc_html( PUS_Types::name( $pus_app->type_id ) . ' · Ansökan #' . $pus_app->id ); ?></p>
			<h1 class="pus-h1"><?php echo esc_html( $pus_title ); ?></h1>
		</div>
	</div>
	<div class="pus-pagehead__aside">
		<?php echo PUS_Portal::badge( $pus_st, 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $pus_app->archived ) : ?>
			<span class="pus-chip"><?php PUS_Icons::e( 'archive' ); ?>Arkiverad</span>
		<?php endif; ?>
	</div>
</div>

<section class="pus-card pus-card--pad pus-progress-card" aria-label="Förlopp">
	<ol class="pus-progress">
		<?php foreach ( $pus_steps as $pus_i => $pus_step ) : ?>
			<li class="is-<?php echo esc_attr( $pus_step[1] ); ?>"<?php echo in_array( $pus_step[1], array( 'current', 'warn' ), true ) ? ' aria-current="step"' : ''; ?>>
				<span class="pus-progress__dot">
					<?php
					if ( 'done' === $pus_step[1] ) {
						PUS_Icons::e( 'check' );
					} elseif ( 'warn' === $pus_step[1] ) {
						PUS_Icons::e( 'alert' );
					} elseif ( 'stop' === $pus_step[1] ) {
						PUS_Icons::e( 'x' );
					} else {
						echo (int) ( $pus_i + 1 );
					}
					?>
				</span>
				<span class="pus-progress__label"><?php echo esc_html( $pus_step[0] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
	<p class="pus-progress__text"><?php echo esc_html( PUS_Statuses::text( $pus_st ) ); ?></p>
</section>

<?php if ( ! $pus_app->archived && PUS_Statuses::SUPPLEMENT === $pus_st ) : ?>
	<section class="pus-card pus-card--action" id="komplettera" aria-labelledby="pus-sup-title">
		<div class="pus-card__head pus-card__head--action">
			<span class="pus-callout__icon"><?php PUS_Icons::e( 'message' ); ?></span>
			<div>
				<h2 class="pus-h2" id="pus-sup-title">Styrelsen behöver mer information</h2>
				<p class="pus-small">Svara här så går ansökan tillbaka till styrelsen.</p>
			</div>
		</div>
		<?php if ( $pus_app->status_message ) : ?>
			<blockquote class="pus-quote"><?php echo nl2br( esc_html( $pus_app->status_message ) ); ?></blockquote>
		<?php endif; ?>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card__body">
			<input type="hidden" name="action" value="pus_supplement">
			<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
			<?php wp_nonce_field( 'pus_supplement' ); ?>
			<div class="pus-field">
				<label for="pus-sup-message">Ditt svar</label>
				<textarea id="pus-sup-message" name="message" rows="4" class="pus-input" placeholder="Skriv ett meddelande till styrelsen"></textarea>
			</div>
			<?php echo PUS_Portal::render( 'partials/dropzone', array( 'id' => 'pus-sup-files', 'help' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="pus-form__actions">
				<button type="submit" class="pus-btn pus-btn--primary">Skicka komplettering</button>
			</div>
		</form>
	</section>
<?php elseif ( $pus_app->status_message && isset( $pus_message_title[ $pus_st ] ) ) : ?>
	<section class="pus-card pus-card--pad pus-card--note">
		<h2 class="pus-h3"><?php echo esc_html( $pus_message_title[ $pus_st ] ); ?></h2>
		<blockquote class="pus-quote"><?php echo nl2br( esc_html( $pus_app->status_message ) ); ?></blockquote>
	</section>
<?php endif; ?>

<div class="pus-split">
	<div class="pus-split__main">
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

		<section class="pus-card">
			<div class="pus-card__head"><h2 class="pus-h2">Historik</h2></div>
			<ol class="pus-timeline">
				<?php foreach ( array_reverse( $args['history'] ) as $pus_h ) : ?>
					<?php
					$pus_who  = $pus_h->user_id ? get_userdata( $pus_h->user_id ) : null;
					$pus_kind = 'status' === $pus_h->event ? 'status-' . $pus_h->status : $pus_h->event;
					?>
					<li class="pus-timeline__item pus-timeline__item--<?php echo esc_attr( $pus_kind ); ?>">
						<span class="pus-timeline__dot" aria-hidden="true"></span>
						<div class="pus-timeline__body">
							<p class="pus-timeline__what"><?php echo esc_html( PUS_Data::history_label( $pus_h ) ); ?></p>
							<p class="pus-timeline__meta">
								<?php echo esc_html( PUS_Data::format_date( $pus_h->created_at, true ) ); ?>
								<?php echo $pus_who && 'status' !== $pus_h->event ? esc_html( ' · ' . $pus_who->display_name ) : ''; ?>
								<?php echo 'status' === $pus_h->event && $pus_h->user_id ? ' · Styrelsen' : ''; ?>
							</p>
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
				<div><dt>Typ</dt><dd><?php echo esc_html( PUS_Types::name( $pus_app->type_id ) ); ?></dd></div>
				<div><dt>Sökande</dt><dd><?php echo esc_html( $pus_app->applicant_name ); ?></dd></div>
				<div><dt>Inskickad</dt><dd><?php echo esc_html( PUS_Data::format_date( $pus_app->created_at, true ) ); ?></dd></div>
				<div><dt>Uppdaterad</dt><dd><?php echo esc_html( PUS_Data::format_date( $pus_app->updated_at, true ) ); ?></dd></div>
			</dl>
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

		<?php if ( $pus_snap ) : ?>
			<section class="pus-card pus-card--pad">
				<h2 class="pus-h3">Skickades från</h2>
				<dl class="pus-meta">
					<?php foreach ( $pus_snap as $pus_row ) : ?>
						<?php
						if ( ! isset( $pus_row['label'], $pus_row['value'] ) || '' === (string) $pus_row['value'] ) {
							continue;
						}
						?>
						<div><dt><?php echo esc_html( $pus_row['label'] ); ?></dt><dd><?php echo esc_html( (string) $pus_row['value'] ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</section>
		<?php endif; ?>

		<?php if ( $pus_can_archive ) : ?>
			<section class="pus-card pus-card--pad pus-card--muted">
				<h2 class="pus-h3">Klar med ansökan?</h2>
				<p class="pus-small">Arkivera den så flyttas den från översikten till arkivet.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="Arkivera ansökan? Den flyttas till arkivet och blir skrivskyddad.">
					<input type="hidden" name="action" value="pus_archive">
					<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
					<?php wp_nonce_field( 'pus_archive' ); ?>
					<button type="submit" class="pus-btn pus-btn--secondary pus-btn--block"><?php PUS_Icons::e( 'archive' ); ?>Arkivera</button>
				</form>
			</section>
		<?php endif; ?>
	</aside>
</div>
