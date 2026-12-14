<?php
/**
 * New application: choose type, then fill in the form (Forminator or built-in).
 *
 * @package PusPortal
 * @var array $args ctx, type, types, old.
 */

defined( 'ABSPATH' ) || exit;

$pus_ctx  = $args['ctx'];
$pus_type = $args['type'];
$pus_old  = $args['old'];
$pus_val  = static function ( $key ) use ( $pus_old ) {
	return isset( $pus_old[ $key ] ) ? $pus_old[ $key ] : '';
};
?>
<?php if ( ! $pus_type ) : ?>
	<div class="pus-page-head"><h2>Ny ansökan</h2></div>
	<p>Välj vad ni vill söka bidrag för.</p>
	<?php if ( ! $args['types'] ) : ?>
		<div class="pus-card"><p>Det finns inga ansökningstyper ännu. Kontakta styrelsen.</p></div>
	<?php else : ?>
		<div class="pus-type-grid">
			<?php foreach ( $args['types'] as $pus_t ) : ?>
				<a class="pus-type-card" href="<?php echo esc_url( PUS_Portal::page_url( 'new', array( 'type' => $pus_t->ID ) ) ); ?>">
					<span class="pus-type-card__title"><?php echo esc_html( $pus_t->post_title ); ?></span>
					<span class="pus-type-card__rule"><?php echo esc_html( PUS_Types::rule_text( $pus_t->ID ) ); ?></span>
					<span class="pus-type-card__arrow" aria-hidden="true">›</span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
<?php else : ?>
	<p class="pus-back"><a href="<?php echo esc_url( PUS_Portal::page_url( 'new' ) ); ?>">‹ Välj en annan typ</a></p>
	<div class="pus-type-intro">
		<span class="pus-type-intro__kicker">Ansök om bidrag till</span>
		<h2><?php echo esc_html( $pus_type->post_title ); ?></h2>
		<?php if ( $pus_type->post_content ) : ?>
			<div class="pus-type-intro__text"><?php echo wp_kses_post( wpautop( $pus_type->post_content ) ); ?></div>
		<?php endif; ?>
		<?php if ( PUS_Types::rule_text( $pus_type->ID ) ) : ?>
			<p class="pus-type-intro__rule"><?php echo esc_html( PUS_Types::rule_text( $pus_type->ID ) ); ?></p>
		<?php endif; ?>
	</div>

	<div class="pus-card">
		<h3>Uppgifter som skickas med</h3>
		<dl class="pus-dl pus-dl--compact">
			<?php foreach ( PUS_Portal::snapshot( $pus_ctx ) as $pus_row ) : ?>
				<dt><?php echo esc_html( $pus_row['label'] ); ?></dt>
				<dd><?php echo '' !== $pus_row['value'] ? esc_html( $pus_row['value'] ) : '<em>saknas</em>'; ?></dd>
			<?php endforeach; ?>
		</dl>
		<p class="pus-muted">Stämmer något inte? Ändra under <a href="<?php echo esc_url( PUS_Portal::page_url( 'profile' ) ); ?>">Min profil</a><?php echo $pus_ctx['is_admin'] ? ' eller <a href="' . esc_url( PUS_Portal::page_url( 'association' ) ) . '">Förening</a>' : ''; ?>.</p>
		<?php if ( '' === $pus_ctx['association']->bank_account ) : ?>
			<div class="pus-notice pus-notice--warning">Föreningen har inget bankgiro/postgiro registrerat. <?php echo $pus_ctx['is_admin'] ? 'Lägg till det under Förening innan bidrag kan betalas ut.' : 'Be föreningens admin att lägga till det.'; ?></div>
		<?php endif; ?>
	</div>

	<?php if ( PUS_Types::form_id( $pus_type->ID ) ) : ?>
		<div class="pus-card pus-forminator">
			<?php echo do_shortcode( '[forminator_form id="' . (int) PUS_Types::form_id( $pus_type->ID ) . '"]' ); ?>
		</div>
	<?php else : ?>
		<div class="pus-card">
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form">
				<input type="hidden" name="action" value="pus_submit_application">
				<input type="hidden" name="type_id" value="<?php echo (int) $pus_type->ID; ?>">
				<?php wp_nonce_field( 'pus_submit_application' ); ?>

				<p class="pus-field">
					<label for="pus-title">Namn på ansökan <span class="pus-req">*</span></label>
					<input id="pus-title" name="title" type="text" required maxlength="200" class="pus-input" value="<?php echo esc_attr( $pus_val( 'title' ) ); ?>" placeholder="Till exempel Sommarläger 2027">
				</p>
				<p class="pus-field">
					<label for="pus-period">När äger det rum?</label>
					<input id="pus-period" name="period" type="text" maxlength="200" class="pus-input" value="<?php echo esc_attr( $pus_val( 'period' ) ); ?>" placeholder="Datum eller period">
				</p>
				<p class="pus-field">
					<label for="pus-description">Beskrivning <span class="pus-req">*</span></label>
					<textarea id="pus-description" name="description" rows="6" required class="pus-input"><?php echo esc_textarea( $pus_val( 'description' ) ); ?></textarea>
					<span class="pus-help">Vad ska ni göra, för vilka och hur många deltar?</span>
				</p>
				<div class="pus-field-row">
					<p class="pus-field">
						<label for="pus-total">Total kostnad (kr) <span class="pus-req">*</span></label>
						<input id="pus-total" name="total_cost" type="text" inputmode="numeric" required class="pus-input" value="<?php echo esc_attr( $pus_val( 'total_cost' ) ); ?>">
					</p>
					<p class="pus-field">
						<label for="pus-amount">Sökt belopp (kr) <span class="pus-req">*</span></label>
						<input id="pus-amount" name="amount" type="text" inputmode="numeric" required class="pus-input" value="<?php echo esc_attr( $pus_val( 'amount' ) ); ?>">
						<?php if ( PUS_Types::rule_text( $pus_type->ID ) ) : ?>
							<span class="pus-help">Riktlinje: <?php echo esc_html( PUS_Types::rule_text( $pus_type->ID ) ); ?>.</span>
						<?php endif; ?>
					</p>
				</div>
				<p class="pus-field">
					<label for="pus-other">Eventuellt annat bidrag</label>
					<textarea id="pus-other" name="other_grants" rows="2" class="pus-input"><?php echo esc_textarea( $pus_val( 'other_grants' ) ); ?></textarea>
					<span class="pus-help">Söker eller har ni fått bidrag från någon annan för samma sak? Ange från vem och belopp.</span>
				</p>
				<p class="pus-field">
					<label for="pus-files">Bilagor</label>
					<input id="pus-files" name="files[]" type="file" multiple class="pus-file" accept=".pdf,.jpg,.jpeg,.png,.heic,.doc,.docx,.xls,.xlsx,.odt,.ods,.txt">
					<span class="pus-help">Till exempel budget, program eller kvitton. <?php echo esc_html( PUS_Files::allowed_label() ); ?></span>
				</p>
				<p class="pus-field pus-check">
					<input id="pus-confirm" name="confirm" type="checkbox" value="1" required>
					<label for="pus-confirm">Jag intygar att uppgifterna stämmer och att församlingen har rapporterat sina barn- och ungdomsgrupper till Pingst ung senast 31 december. <span class="pus-req">*</span></label>
				</p>
				<p><button type="submit" class="pus-btn">Skicka ansökan</button></p>
			</form>
		</div>
	<?php endif; ?>
<?php endif; ?>
