<?php
/**
 * Board: requests from new associations.
 *
 * @package PusPortal
 * @var array $args requests.
 */

defined( 'ABSPATH' ) || exit;

$pus_new  = array();
$pus_done = array();
foreach ( $args['requests'] as $pus_r ) {
	if ( $pus_r->handled ) {
		$pus_done[] = $pus_r;
	} else {
		$pus_new[] = $pus_r;
	}
}
$pus_groups = array(
	array( 'Nya', $pus_new, 'Inga nya förfrågningar. Föreningar skickar dem via sidan Ny förening.' ),
	array( 'Hanterade', $pus_done, '' ),
);
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Förfrågningar</h1>
		<p class="pus-lead">Föreningar som vill börja söka bidrag. Skapa föreningen så får kontaktpersonen ett välkomstmejl.</p>
	</div>
</div>

<?php foreach ( $pus_groups as $pus_g ) : ?>
	<?php
	if ( ! $pus_g[1] && '' === $pus_g[2] ) {
		continue;
	}
	?>
	<section class="pus-section-block" aria-label="<?php echo esc_attr( $pus_g[0] ); ?>">
		<h2 class="pus-h3 pus-section-block__title"><?php echo esc_html( $pus_g[0] ); ?> <span class="pus-count"><?php echo count( $pus_g[1] ); ?></span></h2>
		<?php if ( ! $pus_g[1] ) : ?>
			<div class="pus-card pus-empty pus-empty--inline">
				<?php PUS_Icons::e( 'mail', 'pus-empty__icon' ); ?>
				<p><?php echo esc_html( $pus_g[2] ); ?></p>
			</div>
		<?php endif; ?>
		<div class="pus-requests">
			<?php foreach ( $pus_g[1] as $pus_r ) : ?>
				<article class="pus-card pus-request<?php echo $pus_r->handled ? ' is-handled' : ''; ?>">
					<div class="pus-request__head">
						<span class="pus-avatar pus-avatar--org" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_r->congregation ) ); ?></span>
						<div>
							<h3 class="pus-request__title"><?php echo esc_html( $pus_r->congregation ); ?></h3>
							<p class="pus-small"><?php echo esc_html( 'Skickad ' . PUS_Data::format_date( $pus_r->created_at ) ); ?></p>
						</div>
						<?php echo $pus_r->handled ? '<span class="pus-chip">Hanterad</span>' : '<span class="pus-chip pus-chip--accent">Ny</span>'; ?>
					</div>
					<dl class="pus-meta">
						<div><dt>Kontakt</dt><dd><?php echo esc_html( $pus_r->name ); ?></dd></div>
						<div><dt>Mejl</dt><dd><a href="mailto:<?php echo esc_attr( $pus_r->email ); ?>"><?php echo esc_html( $pus_r->email ); ?></a></dd></div>
						<?php if ( $pus_r->phone ) : ?>
							<div><dt>Telefon</dt><dd><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $pus_r->phone ) ); ?>"><?php echo esc_html( $pus_r->phone ); ?></a></dd></div>
						<?php endif; ?>
					</dl>
					<?php if ( $pus_r->message ) : ?>
						<blockquote class="pus-quote"><?php echo nl2br( esc_html( $pus_r->message ) ); ?></blockquote>
					<?php endif; ?>
					<div class="pus-request__actions">
						<?php if ( ! $pus_r->handled ) : ?>
							<a class="pus-btn pus-btn--primary" href="<?php echo esc_url( PUS_Board::url( 'foreningar', array( 'fran' => $pus_r->id ) ) . '#ny-forening' ); ?>"><?php PUS_Icons::e( 'plus' ); ?>Skapa förening</a>
						<?php endif; ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="pus_admin_request_toggle">
							<input type="hidden" name="request_id" value="<?php echo (int) $pus_r->id; ?>">
							<?php wp_nonce_field( 'pus_admin_request_toggle' ); ?>
							<button type="submit" class="pus-btn pus-btn--ghost"><?php echo $pus_r->handled ? 'Markera som ny' : 'Markera hanterad'; ?></button>
						</form>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
<?php endforeach; ?>
