<?php
/**
 * Application list (active or archive).
 *
 * @package PusPortal
 * @var array $args apps, archived, ctx.
 */

defined( 'ABSPATH' ) || exit;

$pus_apps     = $args['apps'];
$pus_archived = $args['archived'];
?>
<div class="pus-page-head">
	<h2><?php echo $pus_archived ? 'Arkiv' : 'Ansökningar'; ?></h2>
	<?php if ( ! $pus_archived ) : ?>
		<a class="pus-btn" href="<?php echo esc_url( PUS_Portal::page_url( 'new' ) ); ?>">Ny ansökan</a>
	<?php endif; ?>
</div>

<?php if ( ! $pus_apps ) : ?>
	<div class="pus-card pus-empty">
		<?php if ( $pus_archived ) : ?>
			<p>Inga arkiverade ansökningar. Ansökningar som är betalda eller har fått avslag kan arkiveras från ansökans sida.</p>
		<?php else : ?>
			<p>Föreningen har inga aktiva ansökningar.</p>
			<p><a class="pus-btn" href="<?php echo esc_url( PUS_Portal::page_url( 'new' ) ); ?>">Skapa den första</a></p>
		<?php endif; ?>
	</div>
<?php else : ?>
	<div class="pus-card pus-card--flush">
		<table class="pus-table">
			<thead>
				<tr>
					<th scope="col">Namn</th>
					<th scope="col">Typ</th>
					<th scope="col">Status</th>
					<th scope="col" class="pus-num">Ansökt belopp</th>
					<th scope="col">Datum</th>
					<th scope="col">Sökande</th>
					<th scope="col">Senast uppdaterad</th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $pus_apps as $pus_app ) : ?>
				<tr class="<?php echo PUS_Statuses::SUPPLEMENT === $pus_app->status && ! $pus_archived ? 'is-attention' : ''; ?>">
					<td data-label="Namn"><a href="<?php echo esc_url( PUS_Portal::application_url( $pus_app->id ) ); ?>"><?php echo esc_html( $pus_app->title ? $pus_app->title : 'Ansökan #' . $pus_app->id ); ?></a></td>
					<td data-label="Typ"><?php echo esc_html( PUS_Types::name( $pus_app->type_id ) ); ?></td>
					<td data-label="Status"><span class="pus-badge pus-badge--<?php echo esc_attr( $pus_app->status ); ?>"><?php echo esc_html( PUS_Statuses::label( $pus_app->status ) ); ?></span></td>
					<td data-label="Ansökt belopp" class="pus-num"><?php echo esc_html( PUS_Data::format_amount( $pus_app->amount ) ); ?></td>
					<td data-label="Datum"><?php echo esc_html( PUS_Data::format_date( $pus_app->created_at ) ); ?></td>
					<td data-label="Sökande"><?php echo esc_html( $pus_app->applicant_name ); ?></td>
					<td data-label="Senast uppdaterad"><?php echo esc_html( PUS_Data::format_date( $pus_app->updated_at, true ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
