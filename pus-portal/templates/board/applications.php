<?php
/**
 * Board: all applications with status tabs, search and filters.
 *
 * @package PusPortal
 * @var array $args apps, tab, assoc, names, types.
 */

defined( 'ABSPATH' ) || exit;

$pus_apps   = $args['apps'];
$pus_tab    = $args['tab'];
$pus_counts = array_fill_keys( array_keys( PUS_Board::tabs() ), 0 );
foreach ( $pus_apps as $pus_app ) {
	if ( $args['assoc'] && (int) $pus_app->association_id !== $args['assoc'] ) {
		continue;
	}
	$pus_group = PUS_Board::group( $pus_app->status );
	if ( isset( $pus_counts[ $pus_group ] ) ) {
		++$pus_counts[ $pus_group ];
	}
	++$pus_counts['all'];
}
$pus_export = wp_nonce_url( admin_url( 'admin-post.php?action=pus_board_export' ), 'pus_board_export' );
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Ansökningar</h1>
		<p class="pus-lead">Alla ansökningar från föreningarna. Öppna en ansökan för att fatta beslut.</p>
	</div>
	<a class="pus-btn pus-btn--secondary" href="<?php echo esc_url( $pus_export ); ?>"><?php PUS_Icons::e( 'download' ); ?>Exportera till Excel</a>
</div>

<section class="pus-card" aria-labelledby="pus-apps-title">
	<h2 class="screen-reader-text" id="pus-apps-title">Lista</h2>
	<div class="pus-tabs pus-tabs--board" role="toolbar" aria-label="Filtrera på status">
		<?php foreach ( PUS_Board::tabs() as $pus_key => $pus_label ) : ?>
			<button type="button" class="pus-tab<?php echo $pus_key === $pus_tab ? ' is-active' : ''; ?>" data-pus-filter="<?php echo esc_attr( $pus_key ); ?>" aria-pressed="<?php echo $pus_key === $pus_tab ? 'true' : 'false'; ?>"><?php echo esc_html( $pus_label ); ?> <span><?php echo (int) $pus_counts[ $pus_key ]; ?></span></button>
		<?php endforeach; ?>
	</div>

	<div class="pus-filters">
		<label class="pus-search">
			<?php PUS_Icons::e( 'search' ); ?>
			<span class="screen-reader-text">Sök</span>
			<input type="search" placeholder="Sök titel, förening, sökande eller nummer" data-pus-search>
		</label>
		<label class="pus-select">
			<span class="screen-reader-text">Förening</span>
			<select data-pus-attr="assoc">
				<option value="">Alla föreningar</option>
				<?php foreach ( $args['names'] as $pus_id => $pus_name ) : ?>
					<option value="<?php echo (int) $pus_id; ?>"<?php selected( $args['assoc'], $pus_id ); ?>><?php echo esc_html( $pus_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="pus-select">
			<span class="screen-reader-text">Typ</span>
			<select data-pus-attr="type">
				<option value="">Alla typer</option>
				<?php foreach ( $args['types'] as $pus_type ) : ?>
					<option value="<?php echo (int) $pus_type->ID; ?>"><?php echo esc_html( get_the_title( $pus_type ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</div>

	<?php if ( ! $pus_apps ) : ?>
		<div class="pus-empty pus-empty--inline">
			<?php PUS_Icons::e( 'inbox', 'pus-empty__icon' ); ?>
			<h3>Inga ansökningar än</h3>
			<p>När en förening skickar en ansökan dyker den upp här.</p>
		</div>
	<?php else : ?>
		<?php
		echo PUS_Portal::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'board/app-list',
			array(
				'apps'          => $pus_apps,
				'names'         => $args['names'],
				'active'        => $pus_tab,
				'assoc'         => $args['assoc'],
				'empty'         => 'Inga ansökningar i den här vyn.',
				'empty_visible' => 0 === $pus_counts[ $pus_tab ],
			)
		);
		?>
	<?php endif; ?>
</section>
