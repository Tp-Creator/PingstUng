<?php
/**
 * Overview (start page when logged in).
 *
 * @package PusPortal
 * @var array $args ctx, apps, stats.
 */

defined( 'ABSPATH' ) || exit;

$pus_ctx   = $args['ctx'];
$pus_apps  = $args['apps'];
$pus_stats = $args['stats'];

$pus_counts = array(
	'action'   => 0,
	'progress' => 0,
	'decided'  => 0,
);
$pus_first_action = null;
foreach ( $pus_apps as $pus_app ) {
	$pus_group = PUS_Portal::status_group( $pus_app->status );
	++$pus_counts[ $pus_group ];
	if ( 'action' === $pus_group && ! $pus_first_action ) {
		$pus_first_action = $pus_app;
	}
}
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Hej <?php echo esc_html( PUS_Portal::first_name( $pus_ctx['user']->display_name ) ); ?>!</h1>
		<p class="pus-lead">Här ser du alla ansökningar från <?php echo esc_html( $pus_ctx['association']->name ); ?>.</p>
	</div>
	<a class="pus-btn pus-btn--primary" href="<?php echo esc_url( PUS_Portal::page_url( 'new' ) ); ?>"><?php PUS_Icons::e( 'plus' ); ?>Ny ansökan</a>
</div>

<?php if ( $pus_first_action ) : ?>
	<a class="pus-callout" href="<?php echo esc_url( PUS_Portal::application_url( $pus_first_action->id ) ); ?>">
		<span class="pus-callout__icon"><?php PUS_Icons::e( 'alert' ); ?></span>
		<span class="pus-callout__text">
			<strong><?php echo 1 === $pus_counts['action'] ? '1 ansökan behöver kompletteras' : esc_html( $pus_counts['action'] . ' ansökningar behöver kompletteras' ); ?></strong>
			<span>Styrelsen behöver mer information om ”<?php echo esc_html( $pus_first_action->title ); ?>”.</span>
		</span>
		<span class="pus-callout__action">Komplettera<?php PUS_Icons::e( 'chevron' ); ?></span>
	</a>
<?php endif; ?>

<div class="pus-stats">
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'inbox' ); ?></span>
		<span class="pus-stat__label">Aktiva ansökningar</span>
		<strong class="pus-stat__value"><?php echo (int) $pus_stats['active']; ?></strong>
	</div>
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'clock' ); ?></span>
		<span class="pus-stat__label">Väntar på styrelsen</span>
		<strong class="pus-stat__value"><?php echo (int) $pus_stats['in_review']; ?></strong>
	</div>
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'coins' ); ?></span>
		<span class="pus-stat__label">Beviljat, ej utbetalt</span>
		<strong class="pus-stat__value"><?php echo esc_html( PUS_Data::format_amount( $pus_stats['approved'] ) ); ?></strong>
	</div>
	<div class="pus-stat">
		<span class="pus-stat__icon"><?php PUS_Icons::e( 'wallet' ); ?></span>
		<span class="pus-stat__label">Utbetalt <?php echo esc_html( gmdate( 'Y' ) ); ?></span>
		<strong class="pus-stat__value"><?php echo esc_html( PUS_Data::format_amount( $pus_stats['paid_year'] ) ); ?></strong>
	</div>
</div>

<section class="pus-card" aria-labelledby="pus-apps-title">
	<div class="pus-card__head">
		<h2 class="pus-h2" id="pus-apps-title">Ansökningar</h2>
		<?php if ( $pus_apps ) : ?>
			<label class="pus-search">
				<?php PUS_Icons::e( 'search' ); ?>
				<span class="screen-reader-text">Sök bland ansökningar</span>
				<input type="search" placeholder="Sök" data-pus-search>
			</label>
		<?php endif; ?>
	</div>

	<?php if ( ! $pus_apps ) : ?>
		<div class="pus-empty pus-empty--inline">
			<?php PUS_Icons::e( 'inbox', 'pus-empty__icon' ); ?>
			<h3>Inga aktiva ansökningar</h3>
			<p>När ni skickar en ansökan dyker den upp här, och du kan följa den hela vägen till utbetalning.</p>
			<p><a class="pus-btn pus-btn--primary" href="<?php echo esc_url( PUS_Portal::page_url( 'new' ) ); ?>"><?php PUS_Icons::e( 'plus' ); ?>Skapa första ansökan</a></p>
		</div>
	<?php else : ?>
		<div class="pus-tabs" role="toolbar" aria-label="Filtrera ansökningar">
			<button type="button" class="pus-tab is-active" data-pus-filter="all" aria-pressed="true">Alla <span><?php echo count( $pus_apps ); ?></span></button>
			<button type="button" class="pus-tab" data-pus-filter="action" aria-pressed="false">Kräver åtgärd <span><?php echo (int) $pus_counts['action']; ?></span></button>
			<button type="button" class="pus-tab" data-pus-filter="progress" aria-pressed="false">Hos styrelsen <span><?php echo (int) $pus_counts['progress']; ?></span></button>
			<button type="button" class="pus-tab" data-pus-filter="decided" aria-pressed="false">Beslutade <span><?php echo (int) $pus_counts['decided']; ?></span></button>
		</div>
		<?php echo PUS_Portal::render( 'partials/app-list', array( 'apps' => $pus_apps ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>
</section>
