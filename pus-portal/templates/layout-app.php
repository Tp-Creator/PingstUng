<?php
/**
 * Logged-in app shell: sidebar (desktop), top bar and tab bar (mobile), main column.
 *
 * @package PusPortal
 * @var array $args content, active, ctx, site, board.
 */

defined( 'ABSPATH' ) || exit;

$pus_ctx    = $args['ctx'];
$pus_active = $args['active'];
$pus_user   = $pus_ctx['user'];
$pus_assoc  = $pus_ctx['association'];
$pus_site   = ! empty( $args['site'] ); // Site header above the shell (app mode).
$pus_board  = ! empty( $args['board'] ); // Board view: board navigation instead of the association's.

$pus_nav = array(
	'dashboard' => array( 'Översikt', 'home' ),
	'new'       => array( 'Ny ansökan', 'plus' ),
	'archive'   => array( 'Arkiv', 'archive' ),
);
$pus_tabs = array(
	'dashboard' => array( 'Översikt', 'home' ),
	'new'       => array( 'Ny', 'plus' ),
	'archive'   => array( 'Arkiv', 'archive' ),
	'profile'   => array( 'Profil', 'user' ),
);
$pus_tab_url = array( 'PUS_Portal', 'page_url' );
if ( $pus_board ) {
	$pus_board_n = PUS_Board::nav();
	$pus_tabs    = $pus_board_n;
	$pus_tab_url = array( 'PUS_Board', 'url' );
}
?>
<div class="pus-app<?php echo $pus_site ? ' pus-app--site' : ''; ?>">
	<?php if ( ! $pus_site ) : ?>
		<a class="pus-skip" href="#pus-content">Hoppa till innehållet</a>
	<?php endif; ?>

	<aside class="pus-sidebar" aria-label="Portalmeny">
		<?php if ( ! $pus_site ) : ?>
			<?php echo PUS_Portal::render( 'partials/brand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endif; ?>

		<?php if ( $pus_board ) : ?>
			<div class="pus-org pus-org--board">
				<span class="pus-org__label">Styrelsen</span>
				<strong class="pus-org__name">Pingst Ung Stockholm</strong>
				<span class="pus-org__role">Bidrag och föreningar</span>
			</div>

			<nav class="pus-nav" aria-label="Styrelsens meny">
				<?php foreach ( $pus_board_n as $pus_key => $pus_item ) : ?>
					<a href="<?php echo esc_url( PUS_Board::url( $pus_key ) ); ?>" class="pus-nav__link<?php echo $pus_key === $pus_active ? ' is-active' : ''; ?>"<?php echo $pus_key === $pus_active ? ' aria-current="page"' : ''; ?>>
						<?php PUS_Icons::e( $pus_item[1] ); ?><span><?php echo esc_html( $pus_item[0] ); ?></span>
						<?php if ( $pus_item[2] ) : ?>
							<span class="pus-nav__badge"><?php echo (int) $pus_item[2]; ?><span class="screen-reader-text"> att hantera</span></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>

				<span class="pus-nav__section">Inställningar</span>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . PUS_Types::POST_TYPE ) ); ?>" class="pus-nav__link">
					<?php PUS_Icons::e( 'file' ); ?><span>Ansökningstyper</span>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=pus-settings' ) ); ?>" class="pus-nav__link">
					<?php PUS_Icons::e( 'settings' ); ?><span>Portalinställningar</span>
				</a>
				<?php if ( $pus_assoc ) : ?>
					<span class="pus-nav__section">Min förening</span>
					<a href="<?php echo esc_url( PUS_Portal::page_url( 'dashboard' ) ); ?>" class="pus-nav__link">
						<?php PUS_Icons::e( 'users' ); ?><span><?php echo esc_html( $pus_assoc->name ); ?></span>
					</a>
				<?php endif; ?>
			</nav>
		<?php elseif ( $pus_assoc ) : ?>
			<div class="pus-org">
				<span class="pus-org__label">Förening</span>
				<strong class="pus-org__name"><?php echo esc_html( $pus_assoc->name ); ?></strong>
				<span class="pus-org__role"><?php echo $pus_ctx['is_admin'] ? 'Förenings-admin' : 'Medlem'; ?></span>
			</div>

			<nav class="pus-nav">
				<?php foreach ( $pus_nav as $pus_key => $pus_item ) : ?>
					<a href="<?php echo esc_url( PUS_Portal::page_url( $pus_key ) ); ?>" class="pus-nav__link<?php echo $pus_key === $pus_active ? ' is-active' : ''; ?>"<?php echo $pus_key === $pus_active ? ' aria-current="page"' : ''; ?>>
						<?php PUS_Icons::e( $pus_item[1] ); ?><span><?php echo esc_html( $pus_item[0] ); ?></span>
					</a>
				<?php endforeach; ?>

				<span class="pus-nav__section">Konto</span>
				<?php if ( $pus_ctx['is_admin'] ) : ?>
					<a href="<?php echo esc_url( PUS_Portal::page_url( 'association' ) ); ?>" class="pus-nav__link<?php echo 'association' === $pus_active ? ' is-active' : ''; ?>"<?php echo 'association' === $pus_active ? ' aria-current="page"' : ''; ?>>
						<?php PUS_Icons::e( 'users' ); ?><span>Förening och medlemmar</span>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( PUS_Portal::page_url( 'profile' ) ); ?>" class="pus-nav__link<?php echo 'profile' === $pus_active ? ' is-active' : ''; ?>"<?php echo 'profile' === $pus_active ? ' aria-current="page"' : ''; ?>>
					<?php PUS_Icons::e( 'user' ); ?><span>Min profil</span>
				</a>
				<?php if ( current_user_can( 'pus_manage' ) ) : ?>
					<a href="<?php echo esc_url( PUS_Board::url() ); ?>" class="pus-nav__link">
						<?php PUS_Icons::e( 'settings' ); ?><span>Styrelsens vy</span>
					</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>

		<?php if ( ! $pus_site ) : ?>
			<div class="pus-sidebar__foot">
				<div class="pus-me">
					<span class="pus-avatar" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_user->display_name ) ); ?></span>
					<span class="pus-me__text">
						<strong><?php echo esc_html( $pus_user->display_name ); ?></strong>
						<span><?php echo esc_html( $pus_user->user_email ); ?></span>
					</span>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="pus_logout">
					<?php wp_nonce_field( 'pus_logout' ); ?>
					<button type="submit" class="pus-nav__link pus-nav__link--button"><?php PUS_Icons::e( 'logout' ); ?><span>Logga ut</span></button>
				</form>
			</div>
		<?php endif; ?>
	</aside>

	<div class="pus-main">
		<?php if ( ! $pus_site ) : ?>
			<header class="pus-topbar">
				<?php echo PUS_Portal::render( 'partials/brand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $pus_ctx['is_admin'] ) : ?>
					<a class="pus-topbar__icon" href="<?php echo esc_url( PUS_Portal::page_url( 'association' ) ); ?>" aria-label="Förening och medlemmar"><?php PUS_Icons::e( 'users' ); ?></a>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="pus_logout">
					<?php wp_nonce_field( 'pus_logout' ); ?>
					<button type="submit" class="pus-topbar__icon" aria-label="Logga ut"><?php PUS_Icons::e( 'logout' ); ?></button>
				</form>
			</header>
		<?php endif; ?>

		<?php if ( $pus_assoc || $pus_board ) : ?>
			<nav class="pus-tabbar" aria-label="<?php echo $pus_board ? 'Styrelsens meny' : 'Portalmeny'; ?>">
				<?php foreach ( $pus_tabs as $pus_key => $pus_item ) : ?>
					<a href="<?php echo esc_url( call_user_func( $pus_tab_url, $pus_key ) ); ?>" class="pus-tabbar__link<?php echo $pus_key === $pus_active ? ' is-active' : ''; ?>"<?php echo $pus_key === $pus_active ? ' aria-current="page"' : ''; ?>>
						<?php PUS_Icons::e( $pus_item[1] ); ?><span><?php echo esc_html( $pus_item[0] ); ?></span>
						<?php if ( ! empty( $pus_item[2] ) ) : ?>
							<span class="pus-tabbar__badge" aria-hidden="true"><?php echo (int) $pus_item[2]; ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<main class="pus-content" id="pus-content" tabindex="-1">
			<?php echo PUS_Portal::notices(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered page content. ?>
		</main>
	</div>
</div>
