<?php
/**
 * Archive (read-only).
 *
 * @package PusPortal
 * @var array $args ctx, apps.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Arkiv</h1>
		<p class="pus-lead">Avslutade ansökningar som har arkiverats. De är skrivskyddade.</p>
	</div>
</div>

<section class="pus-card">
	<?php if ( ! $args['apps'] ) : ?>
		<div class="pus-empty pus-empty--inline">
			<?php PUS_Icons::e( 'archive', 'pus-empty__icon' ); ?>
			<h3>Arkivet är tomt</h3>
			<p>När en ansökan är utbetald eller har fått avslag kan du arkivera den från ansökans sida.</p>
		</div>
	<?php else : ?>
		<div class="pus-card__head">
			<h2 class="pus-h2"><?php echo count( $args['apps'] ); ?> arkiverade</h2>
			<label class="pus-search">
				<?php PUS_Icons::e( 'search' ); ?>
				<span class="screen-reader-text">Sök i arkivet</span>
				<input type="search" placeholder="Sök" data-pus-search>
			</label>
		</div>
		<?php echo PUS_Portal::render( 'partials/app-list', array( 'apps' => $args['apps'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>
</section>
