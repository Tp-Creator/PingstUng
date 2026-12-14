<?php
/**
 * Site header in app mode: the main site's navigation (logo, menu) plus the account menu,
 * so moving from pingstungsthlm.nu to the portal feels like one site.
 *
 * @package PusPortal
 * @var array $args ctx (array|null), key (string).
 */

defined( 'ABSPATH' ) || exit;

$pus_ctx  = $args['ctx'];
$pus_key  = $args['key'];
$pus_icon = get_site_icon_url( 96 );
$pus_main = PUS_Portal::main_site_url();
$pus_user = $pus_ctx ? $pus_ctx['user'] : null;

$pus_account = array();
if ( $pus_ctx ) {
	if ( $pus_ctx['association'] ) {
		$pus_account[] = array( 'Översikt', PUS_Portal::page_url( 'dashboard' ), 'home', true );
		if ( $pus_ctx['is_admin'] ) {
			$pus_account[] = array( 'Förening och medlemmar', PUS_Portal::page_url( 'association' ), 'users', false );
		}
		$pus_account[] = array( 'Min profil', PUS_Portal::page_url( 'profile' ), 'user', true );
	}
	if ( current_user_can( 'pus_manage' ) ) {
		$pus_account[] = array( 'Styrelsens vy', admin_url( 'admin.php?page=pus-portal' ), 'settings', false );
	}
}
?>
<header class="pus-site">
	<a class="pus-skip" href="#pus-content">Hoppa till innehållet</a>
	<div class="pus-site__inner">
		<a class="pus-site__logo" href="<?php echo esc_url( $pus_main ); ?>">
			<?php if ( $pus_icon ) : ?>
				<img src="<?php echo esc_url( $pus_icon ); ?>" alt="" width="40" height="40">
			<?php else : ?>
				<span class="pus-site__mark" aria-hidden="true">PU</span>
			<?php endif; ?>
			<span class="pus-site__name">Pingst Ung Stockholm</span>
		</a>
		<span class="pus-site__tag">Ansökningsportal</span>

		<nav class="pus-site__nav" aria-label="Huvudmeny">
			<?php echo PUS_Portal::site_menu( 'pus-site__menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu() output. ?>
		</nav>

		<div class="pus-site__actions">
			<?php if ( $pus_user ) : ?>
				<details class="pus-menu pus-account">
					<summary class="pus-account__button" aria-label="Kontomeny">
						<span class="pus-account__avatar" aria-hidden="true"><?php echo esc_html( PUS_Portal::initials( $pus_user->display_name ) ); ?></span>
						<span class="pus-account__name"><?php echo esc_html( PUS_Portal::first_name( $pus_user->display_name ) ); ?></span>
						<?php PUS_Icons::e( 'chevron', 'pus-account__chev' ); ?>
					</summary>
					<div class="pus-menu__panel">
						<div class="pus-account__who">
							<strong><?php echo esc_html( $pus_user->display_name ); ?></strong>
							<span><?php echo esc_html( $pus_user->user_email ); ?></span>
						</div>
						<?php foreach ( $pus_account as $pus_item ) : ?>
							<a class="pus-menu__item" href="<?php echo esc_url( $pus_item[1] ); ?>"><?php PUS_Icons::e( $pus_item[2] ); ?><?php echo esc_html( $pus_item[0] ); ?></a>
						<?php endforeach; ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="pus_logout">
							<?php wp_nonce_field( 'pus_logout' ); ?>
							<button type="submit" class="pus-menu__item"><?php PUS_Icons::e( 'logout' ); ?>Logga ut</button>
						</form>
					</div>
				</details>
			<?php elseif ( 'login' !== $pus_key ) : ?>
				<a class="pus-site__login" href="<?php echo esc_url( PUS_Portal::page_url( 'login' ) ); ?>">Logga in</a>
			<?php endif; ?>

			<details class="pus-menu pus-burger">
				<summary class="pus-burger__button" aria-label="Meny">
					<span class="pus-burger__icon" aria-hidden="true"><span></span></span>
				</summary>
				<div class="pus-menu__panel pus-burger__panel">
					<?php echo PUS_Portal::site_menu( 'pus-burger__menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu() output. ?>
					<?php if ( $pus_user ) : ?>
						<div class="pus-burger__account">
							<div class="pus-account__who">
								<strong><?php echo esc_html( $pus_user->display_name ); ?></strong>
								<span><?php echo esc_html( $pus_user->user_email ); ?></span>
							</div>
							<?php foreach ( $pus_account as $pus_item ) : ?>
								<?php
								if ( $pus_item[3] ) {
									continue; // Already in the mobile tab bar.
								}
								?>
								<a class="pus-menu__item" href="<?php echo esc_url( $pus_item[1] ); ?>"><?php PUS_Icons::e( $pus_item[2] ); ?><?php echo esc_html( $pus_item[0] ); ?></a>
							<?php endforeach; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="pus_logout">
								<?php wp_nonce_field( 'pus_logout' ); ?>
								<button type="submit" class="pus-menu__item"><?php PUS_Icons::e( 'logout' ); ?>Logga ut</button>
							</form>
						</div>
					<?php endif; ?>
				</div>
			</details>
		</div>
	</div>
</header>
