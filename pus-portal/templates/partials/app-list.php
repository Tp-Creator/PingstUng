<?php
/**
 * Application list rows (overview and archive).
 *
 * @package PusPortal
 * @var array $args apps.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="pus-list">
	<div class="pus-list__head" aria-hidden="true">
		<span>Ansökan</span>
		<span>Status</span>
		<span class="pus-num">Sökt belopp</span>
		<span>Uppdaterad</span>
	</div>
	<ul class="pus-list__rows">
	<?php foreach ( $args['apps'] as $pus_app ) : ?>
		<?php
		$pus_type   = PUS_Types::name( $pus_app->type_id );
		$pus_title  = $pus_app->title ? $pus_app->title : 'Ansökan #' . $pus_app->id;
		$pus_search = mb_strtolower( $pus_title . ' ' . $pus_type . ' ' . $pus_app->applicant_name . ' ' . PUS_Statuses::label( $pus_app->status ) );
		?>
		<li class="pus-list__item" data-group="<?php echo esc_attr( PUS_Portal::status_group( $pus_app->status ) ); ?>" data-search="<?php echo esc_attr( $pus_search ); ?>">
		<a class="pus-row<?php echo PUS_Statuses::SUPPLEMENT === $pus_app->status && ! $pus_app->archived ? ' is-attention' : ''; ?>" href="<?php echo esc_url( PUS_Portal::application_url( $pus_app->id ) ); ?>">
			<span class="pus-row__main">
				<span class="pus-tile" aria-hidden="true"><?php PUS_Icons::e( PUS_Icons::for_type( $pus_app->type_id ) ); ?></span>
				<span class="pus-row__text">
					<strong class="pus-row__title"><?php echo esc_html( $pus_title ); ?></strong>
					<span class="pus-row__meta"><?php echo esc_html( $pus_type . ' · ' . $pus_app->applicant_name . ' · Inskickad ' . PUS_Data::format_date( $pus_app->created_at ) ); ?></span>
				</span>
			</span>
			<span class="pus-row__status"><?php echo PUS_Portal::badge( $pus_app->status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="pus-row__amount pus-num"><?php echo esc_html( PUS_Data::format_amount( $pus_app->amount ) ); ?></span>
			<span class="pus-row__date"><?php echo esc_html( PUS_Data::format_date( $pus_app->updated_at ) ); ?></span>
			<span class="pus-row__chev" aria-hidden="true"><?php PUS_Icons::e( 'chevron' ); ?></span>
		</a>
		</li>
	<?php endforeach; ?>
	</ul>
	<p class="pus-list__none" hidden>Inga ansökningar matchar.</p>
</div>
