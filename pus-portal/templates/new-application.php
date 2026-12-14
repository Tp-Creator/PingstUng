<?php
/**
 * New application: step 1 choose type, step 2 fill in (Forminator or built-in form).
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
$pus_chips = static function ( $type_id ) {
	$out     = '';
	$percent = get_post_meta( $type_id, '_pus_percent', true );
	$cap     = get_post_meta( $type_id, '_pus_cap', true );
	$note    = get_post_meta( $type_id, '_pus_cap_note', true );
	if ( '' !== $percent ) {
		$out .= '<span class="pus-chip">' . esc_html( (int) $percent . ' % av kostnaden' ) . '</span>';
	}
	if ( '' !== $cap ) {
		$out .= '<span class="pus-chip">' . esc_html( 'Max ' . PUS_Data::format_amount( (int) $cap ) . ( $note ? ' ' . $note : '' ) ) . '</span>';
	}
	return $out;
};
$pus_step = $pus_type ? 2 : 1;
?>
<ol class="pus-steps" aria-label="Steg">
	<li class="<?php echo 1 === $pus_step ? 'is-current' : 'is-done'; ?>"<?php echo 1 === $pus_step ? ' aria-current="step"' : ''; ?>><span class="pus-steps__num"><?php echo 1 === $pus_step ? '1' : PUS_Icons::get( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>Välj typ</li>
	<li class="<?php echo 2 === $pus_step ? 'is-current' : ''; ?>"<?php echo 2 === $pus_step ? ' aria-current="step"' : ''; ?>><span class="pus-steps__num">2</span>Fyll i ansökan</li>
	<li><span class="pus-steps__num">3</span>Skicka</li>
</ol>

<?php if ( ! $pus_type ) : ?>
	<div class="pus-pagehead">
		<div>
			<h1 class="pus-h1">Ny ansökan</h1>
			<p class="pus-lead">Vad vill ni söka bidrag för?</p>
		</div>
	</div>

	<?php if ( ! $args['types'] ) : ?>
		<div class="pus-empty"><?php PUS_Icons::e( 'info', 'pus-empty__icon' ); ?><h2>Inga ansökningstyper ännu</h2><p>Kontakta styrelsen.</p></div>
	<?php else : ?>
		<div class="pus-types">
			<?php foreach ( $args['types'] as $pus_t ) : ?>
				<a class="pus-type" href="<?php echo esc_url( PUS_Portal::page_url( 'new', array( 'type' => $pus_t->ID ) ) ); ?>">
					<span class="pus-tile pus-tile--lg" aria-hidden="true"><?php PUS_Icons::e( PUS_Icons::for_type( $pus_t->ID ) ); ?></span>
					<span class="pus-type__body">
						<strong class="pus-type__title"><?php echo esc_html( $pus_t->post_title ); ?></strong>
						<?php if ( $pus_t->post_content ) : ?>
							<span class="pus-type__desc"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $pus_t->post_content ), 22 ) ); ?></span>
						<?php endif; ?>
						<span class="pus-type__chips"><?php echo $pus_chips( $pus_t->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					</span>
					<span class="pus-type__go" aria-hidden="true"><?php PUS_Icons::e( 'chevron' ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

<?php else : ?>
	<a class="pus-backlink" href="<?php echo esc_url( PUS_Portal::page_url( 'new' ) ); ?>"><?php PUS_Icons::e( 'arrow-left' ); ?>Byt typ</a>
	<div class="pus-pagehead">
		<div class="pus-pagehead__title">
			<span class="pus-tile pus-tile--lg" aria-hidden="true"><?php PUS_Icons::e( PUS_Icons::for_type( $pus_type->ID ) ); ?></span>
			<div>
				<h1 class="pus-h1"><?php echo esc_html( $pus_type->post_title ); ?></h1>
				<div class="pus-type__chips"><?php echo $pus_chips( $pus_type->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</div>
		</div>
	</div>

	<div class="pus-split">
		<div class="pus-split__main">
			<?php if ( PUS_Types::form_id( $pus_type->ID ) ) : ?>
				<section class="pus-card pus-card--pad pus-forminator">
					<?php echo do_shortcode( '[forminator_form id="' . (int) PUS_Types::form_id( $pus_type->ID ) . '"]' ); ?>
				</section>
			<?php else : ?>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card" novalidate data-pus-validate>
					<input type="hidden" name="action" value="pus_submit_application">
					<input type="hidden" name="type_id" value="<?php echo (int) $pus_type->ID; ?>">
					<?php wp_nonce_field( 'pus_submit_application' ); ?>

					<fieldset class="pus-section">
						<legend class="pus-section__title"><span>1</span>Om aktiviteten</legend>
						<div class="pus-field">
							<label for="pus-title">Namn på ansökan <span class="pus-req" aria-hidden="true">*</span></label>
							<input id="pus-title" name="title" type="text" required maxlength="200" class="pus-input" value="<?php echo esc_attr( $pus_val( 'title' ) ); ?>" placeholder="Till exempel Sommarläger 2027">
						</div>
						<div class="pus-field">
							<label for="pus-period">När äger det rum?</label>
							<input id="pus-period" name="period" type="text" maxlength="200" class="pus-input" value="<?php echo esc_attr( $pus_val( 'period' ) ); ?>" placeholder="Datum eller period">
						</div>
						<div class="pus-field">
							<label for="pus-description">Beskrivning <span class="pus-req" aria-hidden="true">*</span></label>
							<textarea id="pus-description" name="description" rows="6" required class="pus-input" aria-describedby="pus-description-help"><?php echo esc_textarea( $pus_val( 'description' ) ); ?></textarea>
							<span class="pus-help" id="pus-description-help">Vad ska ni göra, för vilka och hur många deltar?</span>
						</div>
					</fieldset>

					<fieldset class="pus-section">
						<legend class="pus-section__title"><span>2</span>Ekonomi</legend>
						<div class="pus-grid2">
							<div class="pus-field">
								<label for="pus-total">Total kostnad <span class="pus-req" aria-hidden="true">*</span></label>
								<span class="pus-affix"><input id="pus-total" name="total_cost" type="text" inputmode="numeric" required class="pus-input" value="<?php echo esc_attr( $pus_val( 'total_cost' ) ); ?>" placeholder="0"><span class="pus-affix__suffix">kr</span></span>
							</div>
							<div class="pus-field">
								<label for="pus-amount">Sökt belopp <span class="pus-req" aria-hidden="true">*</span></label>
								<span class="pus-affix"><input id="pus-amount" name="amount" type="text" inputmode="numeric" required class="pus-input" value="<?php echo esc_attr( $pus_val( 'amount' ) ); ?>" placeholder="0" aria-describedby="pus-amount-help"><span class="pus-affix__suffix">kr</span></span>
								<?php if ( PUS_Types::rule_text( $pus_type->ID ) ) : ?>
									<span class="pus-help" id="pus-amount-help">Riktlinje: <?php echo esc_html( PUS_Types::rule_text( $pus_type->ID ) ); ?>.</span>
								<?php endif; ?>
							</div>
						</div>
						<div class="pus-field">
							<label for="pus-other">Eventuellt annat bidrag</label>
							<textarea id="pus-other" name="other_grants" rows="2" class="pus-input" aria-describedby="pus-other-help"><?php echo esc_textarea( $pus_val( 'other_grants' ) ); ?></textarea>
							<span class="pus-help" id="pus-other-help">Söker eller har ni fått bidrag från någon annan för samma sak? Ange från vem och belopp.</span>
						</div>
					</fieldset>

					<fieldset class="pus-section">
						<legend class="pus-section__title"><span>3</span>Bilagor</legend>
						<?php echo PUS_Portal::render( 'partials/dropzone', array( 'id' => 'pus-files', 'help' => 'Till exempel budget, program eller kvitton.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</fieldset>

					<fieldset class="pus-section">
						<legend class="pus-section__title"><span>4</span>Intyg</legend>
						<label class="pus-check" for="pus-confirm">
							<input id="pus-confirm" name="confirm" type="checkbox" value="1" required>
							<span>Jag intygar att uppgifterna stämmer och att församlingen har rapporterat sina barn- och ungdomsgrupper till Pingst ung senast 31 december.</span>
						</label>
					</fieldset>

					<div class="pus-form__actions">
						<a class="pus-btn pus-btn--ghost" href="<?php echo esc_url( PUS_Portal::page_url( 'dashboard' ) ); ?>">Avbryt</a>
						<button type="submit" class="pus-btn pus-btn--primary">Skicka ansökan</button>
					</div>
				</form>
			<?php endif; ?>
		</div>

		<aside class="pus-split__side">
			<section class="pus-card pus-card--pad">
				<h2 class="pus-h3">Skickas från</h2>
				<dl class="pus-meta">
					<?php foreach ( PUS_Portal::snapshot( $pus_ctx ) as $pus_row ) : ?>
						<div>
							<dt><?php echo esc_html( $pus_row['label'] ); ?></dt>
							<dd><?php echo '' !== $pus_row['value'] ? esc_html( $pus_row['value'] ) : '<span class="pus-missing">Saknas</span>'; ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
				<?php if ( '' === $pus_ctx['association']->bank_account ) : ?>
					<p class="pus-inline-warning"><?php PUS_Icons::e( 'alert' ); ?><span>Bankgiro/postgiro saknas. <?php echo $pus_ctx['is_admin'] ? 'Lägg till det under Förening och medlemmar.' : 'Be föreningens admin lägga till det.'; ?></span></p>
				<?php endif; ?>
				<p class="pus-small">Fel uppgifter? Ändra under <a href="<?php echo esc_url( PUS_Portal::page_url( 'profile' ) ); ?>">Min profil</a><?php echo $pus_ctx['is_admin'] ? ' eller <a href="' . esc_url( PUS_Portal::page_url( 'association' ) ) . '">Förening</a>' : ''; ?>.</p>
			</section>
			<?php if ( $pus_type->post_content ) : ?>
				<section class="pus-card pus-card--pad">
					<h2 class="pus-h3">Om <?php echo esc_html( mb_strtolower( $pus_type->post_title ) ); ?></h2>
					<div class="pus-prose"><?php echo wp_kses_post( wpautop( $pus_type->post_content ) ); ?></div>
				</section>
			<?php endif; ?>
			<section class="pus-card pus-card--pad pus-card--muted">
				<h2 class="pus-h3">Bra att veta</h2>
				<ul class="pus-ticks">
					<li>Ansökningar tas upp löpande på styrelsemöten.</li>
					<li>Du får ett mejl när något händer med ansökan.</li>
					<li>Alla i föreningen kan följa ansökan i portalen.</li>
				</ul>
			</section>
		</aside>
	</div>
<?php endif; ?>
