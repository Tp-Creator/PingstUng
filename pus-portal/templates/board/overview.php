<?php
/**
 * Board overview: key figures, what is waiting for the board, latest activity.
 *
 * @package PusPortal
 * @var array $args ctx, counts, review, payouts, recent, names.
 */

defined( 'ABSPATH' ) || exit;

$pus_c       = $args['counts'];
$pus_review  = $args['review'];
$pus_payouts = $args['payouts'];

$pus_summary = array();
if ( $pus_c['review'] ) {
	$pus_summary[] = 1 === $pus_c['review'] ? '1 ansökan väntar på granskning' : $pus_c['review'] . ' ansökningar väntar på granskning';
}
if ( $pus_c['approved'] ) {
	$pus_summary[] = 1 === $pus_c['approved'] ? '1 godkänd ansökan ska betalas ut' : $pus_c['approved'] . ' godkända ansökningar ska betalas ut';
}
$pus_lead = $pus_summary ? implode( ' och ', $pus_summary ) . '.' : 'Allt är granskat och utbetalt. Bra jobbat!';

$pus_kpis = array(
	array( 'review', 'clock', 'Att granska', (string) $pus_c['review'], 'ansökningar' ),
	array( 'supplement', 'message', 'Väntar på komplettering', (string) $pus_c['supplement'], 'hos föreningarna' ),
	array( 'approved', 'coins', 'Att betala ut', PUS_Data::format_amount( $pus_c['approved_sum'] ), 1 === $pus_c['approved'] ? '1 ansökan' : $pus_c['approved'] . ' ansökningar' ),
	array( 'paid', 'wallet', 'Utbetalt ' . gmdate( 'Y' ), PUS_Data::format_amount( $pus_c['paid_year'] ), 1 === $pus_c['paid_count'] ? '1 ansökan' : $pus_c['paid_count'] . ' ansökningar' ),
);
?>
<div class="pus-pagehead">
	<div>
		<p class="pus-eyebrow">Styrelsen</p>
		<h1 class="pus-h1">Hej <?php echo esc_html( PUS_Portal::first_name( $args['ctx']['user']->display_name ) ); ?>!</h1>
		<p class="pus-lead"><?php echo esc_html( $pus_lead ); ?></p>
	</div>
	<a class="pus-btn pus-btn--secondary" href="<?php echo esc_url( PUS_Board::url( 'ansokningar', array( 'flik' => 'all' ) ) ); ?>"><?php PUS_Icons::e( 'inbox' ); ?>Alla ansökningar</a>
</div>

<?php if ( $pus_c['requests'] ) : ?>
	<a class="pus-callout pus-callout--info" href="<?php echo esc_url( PUS_Board::url( 'forfragningar' ) ); ?>">
		<span class="pus-callout__icon"><?php PUS_Icons::e( 'mail' ); ?></span>
		<span class="pus-callout__text">
			<strong><?php echo 1 === $pus_c['requests'] ? '1 ny förening vill börja använda portalen' : esc_html( $pus_c['requests'] . ' nya föreningar vill börja använda portalen' ); ?></strong>
			<span>Granska förfrågan och skapa föreningen med ett klick.</span>
		</span>
		<span class="pus-callout__action">Visa<?php PUS_Icons::e( 'chevron' ); ?></span>
	</a>
<?php endif; ?>

<div class="pus-stats">
	<?php foreach ( $pus_kpis as $pus_k ) : ?>
		<a class="pus-stat pus-stat--link<?php echo 'review' === $pus_k[0] && $pus_c['review'] ? ' is-hot' : ''; ?>" href="<?php echo esc_url( PUS_Board::url( 'ansokningar', array( 'flik' => $pus_k[0] ) ) ); ?>">
			<span class="pus-stat__icon"><?php PUS_Icons::e( $pus_k[1] ); ?></span>
			<span class="pus-stat__label"><?php echo esc_html( $pus_k[2] ); ?></span>
			<strong class="pus-stat__value"><?php echo esc_html( $pus_k[3] ); ?></strong>
			<span class="pus-stat__sub"><?php echo esc_html( $pus_k[4] ); ?></span>
		</a>
	<?php endforeach; ?>
</div>

<div class="pus-split pus-split--board">
	<div class="pus-split__main">
		<section class="pus-card" aria-labelledby="pus-todo-title">
			<div class="pus-card__head">
				<div>
					<h2 class="pus-h2" id="pus-todo-title">Att granska <span class="pus-count"><?php echo count( $pus_review ); ?></span></h2>
					<p class="pus-small">Äldst först. Öppna en ansökan för att fatta beslut.</p>
				</div>
			</div>
			<?php if ( $pus_review ) : ?>
				<?php
				echo PUS_Portal::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'board/app-list',
					array(
						'apps'    => $pus_review,
						'names'   => $args['names'],
						'waiting' => true,
					)
				);
				?>
			<?php else : ?>
				<div class="pus-empty pus-empty--inline">
					<?php PUS_Icons::e( 'check', 'pus-empty__icon' ); ?>
					<h3>Inget att granska</h3>
					<p>Nya ansökningar och kompletteringar hamnar här.</p>
				</div>
			<?php endif; ?>
		</section>

		<section class="pus-card" aria-labelledby="pus-pay-title">
			<div class="pus-card__head">
				<div>
					<h2 class="pus-h2" id="pus-pay-title">Att betala ut <span class="pus-count"><?php echo count( $pus_payouts ); ?></span></h2>
					<p class="pus-small">Godkända ansökningar. Markera som betald när pengarna är skickade.</p>
				</div>
			</div>
			<?php if ( $pus_payouts ) : ?>
				<?php
				echo PUS_Portal::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'board/app-list',
					array(
						'apps'    => $pus_payouts,
						'names'   => $args['names'],
						'waiting' => true,
					)
				);
				?>
			<?php else : ?>
				<div class="pus-empty pus-empty--inline">
					<?php PUS_Icons::e( 'wallet', 'pus-empty__icon' ); ?>
					<h3>Inga utbetalningar väntar</h3>
				</div>
			<?php endif; ?>
		</section>
	</div>

	<aside class="pus-split__side">
		<section class="pus-card pus-card--pad" aria-labelledby="pus-recent-title">
			<h2 class="pus-h3" id="pus-recent-title">Senaste händelser</h2>
			<?php if ( ! $args['recent'] ) : ?>
				<p class="pus-small">Inget har hänt än.</p>
			<?php else : ?>
				<ol class="pus-feed">
					<?php foreach ( $args['recent'] as $pus_h ) : ?>
						<?php
						$pus_kind  = 'status' === $pus_h->event ? 'status-' . $pus_h->status : $pus_h->event;
						$pus_assoc = isset( $args['names'][ (int) $pus_h->association_id ] ) ? $args['names'][ (int) $pus_h->association_id ] : '';
						?>
						<li class="pus-feed__item pus-feed__item--<?php echo esc_attr( $pus_kind ); ?>">
							<span class="pus-feed__dot" aria-hidden="true"></span>
							<a href="<?php echo esc_url( PUS_Board::url( 'ansokan', array( 'id' => $pus_h->application_id ) ) ); ?>">
								<strong><?php echo esc_html( PUS_Data::history_label( $pus_h ) ); ?></strong>
								<span class="pus-feed__title"><?php echo esc_html( $pus_h->title ? $pus_h->title : 'Ansökan #' . $pus_h->application_id ); ?></span>
								<span class="pus-feed__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $pus_assoc, PUS_Data::format_date( $pus_h->created_at ) ) ) ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</section>
	</aside>
</div>
