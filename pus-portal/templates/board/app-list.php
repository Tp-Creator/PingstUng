<?php
/**
 * Board application rows: like the members' list, plus association and filter data.
 *
 * @package PusPortal
 * @var array $args apps, names (id => association name), active (tab, optional),
 *                  assoc (association filter, optional), waiting (bool, optional),
 *                  hide_assoc (bool, optional), empty (text, optional).
 */

defined( 'ABSPATH' ) || exit;

$pus_active  = isset( $args['active'] ) ? $args['active'] : 'all';
$pus_assoc   = isset( $args['assoc'] ) ? (int) $args['assoc'] : 0;
$pus_waiting = ! empty( $args['waiting'] );
$pus_hide    = ! empty( $args['hide_assoc'] );
$pus_names   = $args['names'];
?>
<div class="pus-list pus-list--board">
	<div class="pus-list__head" aria-hidden="true">
		<span>Ansökan</span>
		<span>Status</span>
		<span class="pus-num">Sökt belopp</span>
		<span><?php echo $pus_waiting ? 'Har väntat' : 'Uppdaterad'; ?></span>
	</div>
	<ul class="pus-list__rows">
	<?php foreach ( $args['apps'] as $pus_app ) : ?>
		<?php
		$pus_type   = PUS_Types::name( $pus_app->type_id );
		$pus_title  = $pus_app->title ? $pus_app->title : 'Ansökan #' . $pus_app->id;
		$pus_name   = isset( $pus_names[ (int) $pus_app->association_id ] ) ? $pus_names[ (int) $pus_app->association_id ] : '';
		$pus_group  = PUS_Board::group( $pus_app->status );
		$pus_search = mb_strtolower( $pus_title . ' ' . $pus_type . ' ' . $pus_name . ' ' . $pus_app->applicant_name . ' #' . $pus_app->id );
		$pus_shown  = ( 'all' === $pus_active || $pus_group === $pus_active ) && ( ! $pus_assoc || (int) $pus_app->association_id === $pus_assoc );
		$pus_meta   = array_filter( array( $pus_hide ? '' : $pus_name, $pus_type, '#' . $pus_app->id ) );
		?>
		<li class="pus-list__item" data-group="<?php echo esc_attr( $pus_group ); ?>" data-search="<?php echo esc_attr( $pus_search ); ?>" data-assoc="<?php echo (int) $pus_app->association_id; ?>" data-type="<?php echo (int) $pus_app->type_id; ?>"<?php echo $pus_shown ? '' : ' hidden'; ?>>
		<a class="pus-row" href="<?php echo esc_url( PUS_Board::url( 'ansokan', array( 'id' => $pus_app->id ) ) ); ?>">
			<span class="pus-row__main">
				<span class="pus-tile" aria-hidden="true"><?php PUS_Icons::e( PUS_Icons::for_type( $pus_app->type_id ) ); ?></span>
				<span class="pus-row__text">
					<strong class="pus-row__title"><?php echo esc_html( $pus_title ); ?></strong>
					<span class="pus-row__meta"><?php echo esc_html( implode( ' · ', $pus_meta ) ); ?></span>
				</span>
			</span>
			<span class="pus-row__status">
				<?php echo PUS_Portal::badge( $pus_app->status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $pus_app->archived ) : ?>
					<span class="pus-chip pus-chip--sm">Arkiverad</span>
				<?php endif; ?>
			</span>
			<span class="pus-row__amount pus-num"><?php echo esc_html( PUS_Data::format_amount( $pus_app->amount ) ); ?></span>
			<span class="pus-row__date"><?php echo esc_html( $pus_waiting ? PUS_Board::days_since( $pus_app->updated_at ) : PUS_Data::format_date( $pus_app->updated_at ) ); ?></span>
			<span class="pus-row__chev" aria-hidden="true"><?php PUS_Icons::e( 'chevron' ); ?></span>
		</a>
		</li>
	<?php endforeach; ?>
	</ul>
	<p class="pus-list__none"<?php echo ! empty( $args['empty_visible'] ) ? '' : ' hidden'; ?>><?php echo esc_html( isset( $args['empty'] ) ? $args['empty'] : 'Inga ansökningar matchar.' ); ?></p>
</div>
