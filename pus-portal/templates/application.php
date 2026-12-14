<?php
/**
 * Application detail: status, submitted data, supplement form, attachments, history, archive.
 *
 * @package PusPortal
 * @var array $args ctx, app, history, attachments.
 */

defined( 'ABSPATH' ) || exit;

$pus_app  = $args['app'];
$pus_data = $pus_app->data;
$pus_st   = $pus_app->status;
?>
<p class="pus-back"><a href="<?php echo esc_url( PUS_Portal::page_url( $pus_app->archived ? 'archive' : 'dashboard' ) ); ?>">‹ Tillbaka</a></p>

<div class="pus-page-head">
	<div>
		<span class="pus-kicker"><?php echo esc_html( PUS_Types::name( $pus_app->type_id ) ); ?></span>
		<h2><?php echo esc_html( $pus_app->title ? $pus_app->title : 'Ansökan #' . $pus_app->id ); ?></h2>
	</div>
	<span class="pus-badge pus-badge--lg pus-badge--<?php echo esc_attr( $pus_st ); ?>"><?php echo esc_html( PUS_Statuses::label( $pus_st ) ); ?></span>
</div>

<div class="pus-card pus-status pus-status--<?php echo esc_attr( $pus_st ); ?>">
	<?php if ( $pus_app->archived ) : ?>
		<p><strong>Arkiverad.</strong> Ansökan är skrivskyddad.</p>
	<?php endif; ?>
	<p><?php echo esc_html( PUS_Statuses::text( $pus_st ) ); ?></p>
	<?php if ( $pus_app->status_message && in_array( $pus_st, array( PUS_Statuses::SUPPLEMENT, PUS_Statuses::REJECTED, PUS_Statuses::APPROVED, PUS_Statuses::PAID ), true ) ) : ?>
		<div class="pus-status__message">
			<strong><?php echo PUS_Statuses::SUPPLEMENT === $pus_st ? 'Det här saknas:' : ( PUS_Statuses::REJECTED === $pus_st ? 'Motivering:' : 'Meddelande från styrelsen:' ); ?></strong>
			<?php echo wp_kses_post( wpautop( esc_html( $pus_app->status_message ) ) ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! $pus_app->archived && in_array( $pus_st, PUS_Statuses::archivable(), true ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-inline-form" data-confirm="Arkivera ansökan? Den flyttas till arkivet och blir skrivskyddad.">
			<input type="hidden" name="action" value="pus_archive">
			<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
			<?php wp_nonce_field( 'pus_archive' ); ?>
			<button type="submit" class="pus-btn pus-btn--secondary">Arkivera</button>
		</form>
	<?php endif; ?>
</div>

<?php if ( ! $pus_app->archived && PUS_Statuses::SUPPLEMENT === $pus_st ) : ?>
	<div class="pus-card pus-card--accent" id="komplettera">
		<h3>Skicka komplettering</h3>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
			<input type="hidden" name="action" value="pus_supplement">
			<input type="hidden" name="application_id" value="<?php echo (int) $pus_app->id; ?>">
			<?php wp_nonce_field( 'pus_supplement' ); ?>
			<p class="pus-field">
				<label for="pus-sup-message">Meddelande</label>
				<textarea id="pus-sup-message" name="message" rows="5" class="pus-input"></textarea>
			</p>
			<p class="pus-field">
				<label for="pus-sup-files">Bilagor</label>
				<input id="pus-sup-files" name="files[]" type="file" multiple class="pus-file" accept=".pdf,.jpg,.jpeg,.png,.heic,.doc,.docx,.xls,.xlsx,.odt,.ods,.txt">
				<span class="pus-help"><?php echo esc_html( PUS_Files::allowed_label() ); ?></span>
			</p>
			<p><button type="submit" class="pus-btn">Skicka komplettering</button></p>
		</form>
	</div>
<?php endif; ?>

<div class="pus-grid-2">
	<div class="pus-card">
		<h3>Inskickat</h3>
		<dl class="pus-dl">
			<dt>Sökt belopp</dt>
			<dd><?php echo esc_html( PUS_Data::format_amount( $pus_app->amount ) ); ?></dd>
			<?php
			$pus_fields = isset( $pus_data['fields'] ) && is_array( $pus_data['fields'] ) ? $pus_data['fields'] : array();
			foreach ( $pus_fields as $pus_row ) :
				if ( ! isset( $pus_row['label'], $pus_row['value'] ) || '' === (string) $pus_row['value'] || 'Sökt belopp' === $pus_row['label'] ) {
					continue;
				}
				?>
				<dt><?php echo esc_html( $pus_row['label'] ); ?></dt>
				<dd><?php echo nl2br( esc_html( (string) $pus_row['value'] ) ); ?></dd>
			<?php endforeach; ?>
		</dl>
	</div>
	<div>
		<div class="pus-card">
			<h3>Sökande</h3>
			<dl class="pus-dl pus-dl--compact">
				<?php
				$pus_snap = isset( $pus_data['snapshot'] ) && is_array( $pus_data['snapshot'] ) ? $pus_data['snapshot'] : array();
				foreach ( $pus_snap as $pus_row ) :
					?>
					<dt><?php echo esc_html( $pus_row['label'] ); ?></dt>
					<dd><?php echo esc_html( (string) $pus_row['value'] ); ?></dd>
				<?php endforeach; ?>
				<dt>Inskickad</dt>
				<dd><?php echo esc_html( PUS_Data::format_date( $pus_app->created_at, true ) ); ?></dd>
			</dl>
		</div>
		<div class="pus-card">
			<h3>Bilagor</h3>
			<?php if ( ! $args['attachments'] ) : ?>
				<p class="pus-muted">Inga bilagor.</p>
			<?php else : ?>
				<ul class="pus-files">
					<?php foreach ( $args['attachments'] as $pus_att ) : ?>
						<li><a href="<?php echo esc_url( PUS_Files::download_url( $pus_att->id ) ); ?>"><?php echo esc_html( $pus_att->original_name ); ?></a> <span class="pus-muted"><?php echo esc_html( size_format( $pus_att->size ) . ' · ' . PUS_Data::format_date( $pus_att->created_at ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</div>

<div class="pus-card">
	<h3>Historik</h3>
	<ol class="pus-history">
		<?php foreach ( array_reverse( $args['history'] ) as $pus_h ) : ?>
			<?php $pus_who = $pus_h->user_id ? get_userdata( $pus_h->user_id ) : null; ?>
			<li>
				<span class="pus-history__date"><?php echo esc_html( PUS_Data::format_date( $pus_h->created_at, true ) ); ?></span>
				<span class="pus-history__what"><?php echo esc_html( PUS_Data::history_label( $pus_h ) ); ?><?php echo $pus_who && 'status' !== $pus_h->event ? esc_html( ' – ' . $pus_who->display_name ) : ''; ?></span>
				<?php if ( 'supplement' === $pus_h->event && $pus_h->message ) : ?>
					<span class="pus-history__msg"><?php echo nl2br( esc_html( $pus_h->message ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
