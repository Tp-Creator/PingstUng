<?php
/**
 * Board: associations list and the form for a new association.
 *
 * @package PusPortal
 * @var array $args rows (association, members, admins, stats), request (join request or null), open (bool).
 */

defined( 'ABSPATH' ) || exit;

$pus_req = $args['request'];
?>
<div class="pus-pagehead">
	<div>
		<h1 class="pus-h1">Föreningar</h1>
		<p class="pus-lead">Föreningar som kan söka bidrag, med medlemmar och ansökningar.</p>
	</div>
	<a class="pus-btn pus-btn--primary" href="<?php echo esc_url( PUS_Board::url( 'foreningar', array( 'ny' => 1 ) ) . '#ny-forening' ); ?>"><?php PUS_Icons::e( 'plus' ); ?>Ny förening</a>
</div>

<?php if ( $args['open'] ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-form pus-card" id="ny-forening" data-pus-validate>
		<input type="hidden" name="action" value="pus_admin_assoc_create">
		<?php wp_nonce_field( 'pus_admin_assoc_create' ); ?>
		<?php if ( $pus_req ) : ?>
			<input type="hidden" name="request_id" value="<?php echo (int) $pus_req->id; ?>">
		<?php endif; ?>
		<div class="pus-card__head">
			<div>
				<h2 class="pus-h2">Ny förening</h2>
				<p class="pus-small"><?php echo $pus_req ? esc_html( 'Ifyllt från förfrågan av ' . $pus_req->name . '. Kontrollera och spara.' ) : 'Föreningen och dess första admin. Admin kan sedan lägga till fler medlemmar själv.'; ?></p>
			</div>
			<a class="pus-iconbtn" href="<?php echo esc_url( PUS_Board::url( 'foreningar' ) ); ?>" aria-label="Stäng"><?php PUS_Icons::e( 'x' ); ?></a>
		</div>
		<div class="pus-section">
			<div class="pus-grid2">
				<div class="pus-field">
					<label for="pus-na-name">Föreningens namn</label>
					<input id="pus-na-name" name="name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_req ? $pus_req->congregation : '' ); ?>">
				</div>
				<div class="pus-field">
					<label for="pus-na-bank">Bankgiro/postgiro <span class="pus-optional">kan fyllas i senare</span></label>
					<input id="pus-na-bank" name="bank_account" type="text" inputmode="numeric" class="pus-input">
				</div>
			</div>
		</div>
		<div class="pus-section">
			<h3 class="pus-section__title">Första admin</h3>
			<div class="pus-grid2">
				<div class="pus-field">
					<label for="pus-na-admin">Namn</label>
					<input id="pus-na-admin" name="admin_name" type="text" required class="pus-input" value="<?php echo esc_attr( $pus_req ? $pus_req->name : '' ); ?>">
				</div>
				<div class="pus-field">
					<label for="pus-na-email">Mejladress</label>
					<input id="pus-na-email" name="admin_email" type="email" required class="pus-input" value="<?php echo esc_attr( $pus_req ? $pus_req->email : '' ); ?>">
				</div>
				<div class="pus-field">
					<label for="pus-na-phone">Telefon <span class="pus-optional">valfritt</span></label>
					<input id="pus-na-phone" name="admin_phone" type="tel" class="pus-input" value="<?php echo esc_attr( $pus_req ? $pus_req->phone : '' ); ?>">
				</div>
			</div>
			<label class="pus-check" for="pus-na-notify">
				<input id="pus-na-notify" type="checkbox" name="notify" value="1" checked>
				<span>Skicka välkomstmejl med inloggningslänk</span>
			</label>
		</div>
		<div class="pus-form__actions">
			<a class="pus-btn pus-btn--ghost" href="<?php echo esc_url( PUS_Board::url( 'foreningar' ) ); ?>">Avbryt</a>
			<button type="submit" class="pus-btn pus-btn--primary">Skapa förening</button>
		</div>
	</form>
<?php endif; ?>

<section class="pus-card" aria-labelledby="pus-assoc-title">
	<div class="pus-card__head">
		<h2 class="pus-h2" id="pus-assoc-title">Alla föreningar <span class="pus-count"><?php echo count( $args['rows'] ); ?></span></h2>
		<?php if ( $args['rows'] ) : ?>
			<label class="pus-search">
				<?php PUS_Icons::e( 'search' ); ?>
				<span class="screen-reader-text">Sök förening</span>
				<input type="search" placeholder="Sök" data-pus-search>
			</label>
		<?php endif; ?>
	</div>
	<?php if ( ! $args['rows'] ) : ?>
		<div class="pus-empty pus-empty--inline">
			<?php PUS_Icons::e( 'users', 'pus-empty__icon' ); ?>
			<h3>Inga föreningar än</h3>
			<p>Skapa den första, eller utgå från en förfrågan.</p>
		</div>
	<?php else : ?>
		<div class="pus-list pus-list--assoc">
			<div class="pus-list__head" aria-hidden="true">
				<span>Förening</span>
				<span>Admin</span>
				<span class="pus-num">Aktiva</span>
				<span class="pus-num">Utbetalt i år</span>
			</div>
			<ul class="pus-list__rows">
				<?php foreach ( $args['rows'] as $pus_row ) : ?>
					<?php
					$pus_a      = $pus_row['association'];
					$pus_admins = wp_list_pluck( $pus_row['admins'], 'display_name' );
					?>
					<li class="pus-list__item" data-search="<?php echo esc_attr( mb_strtolower( $pus_a->name . ' ' . implode( ' ', $pus_admins ) ) ); ?>">
						<a class="pus-row" href="<?php echo esc_url( PUS_Board::url( 'forening', array( 'id' => $pus_a->id ) ) ); ?>">
							<span class="pus-row__main">
								<span class="pus-avatar pus-avatar--org" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_a->name ) ); ?></span>
								<span class="pus-row__text">
									<strong class="pus-row__title"><?php echo esc_html( $pus_a->name ); ?></strong>
									<span class="pus-row__meta"><?php echo esc_html( ( 1 === $pus_row['members'] ? '1 medlem' : $pus_row['members'] . ' medlemmar' ) . ( $pus_a->bank_account ? ' · BG ' . $pus_a->bank_account : ' · Bankgiro saknas' ) ); ?></span>
								</span>
							</span>
							<span class="pus-row__status pus-row__admins"><?php echo esc_html( $pus_admins ? implode( ', ', $pus_admins ) : 'Ingen admin' ); ?></span>
							<span class="pus-row__amount pus-num"><?php echo (int) $pus_row['stats']['active']; ?></span>
							<span class="pus-row__date pus-num"><?php echo esc_html( PUS_Data::format_amount( $pus_row['stats']['paid_year'] ) ); ?></span>
							<span class="pus-row__chev" aria-hidden="true"><?php PUS_Icons::e( 'chevron' ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="pus-list__none" hidden>Ingen förening matchar.</p>
		</div>
	<?php endif; ?>
</section>
