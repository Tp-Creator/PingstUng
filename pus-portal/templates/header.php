<?php
/**
 * Shared portal header: association name, navigation, profile menu.
 *
 * @package PusPortal
 * @var array $args active, ctx.
 */

defined( 'ABSPATH' ) || exit;

$pus_ctx    = $args['ctx'];
$pus_active = $args['active'];
if ( ! $pus_ctx ) {
	return;
}
$pus_nav = array(
	'dashboard' => 'Ansökningar',
	'new'       => 'Ny ansökan',
	'archive'   => 'Arkiv',
);
if ( $pus_ctx['is_admin'] ) {
	$pus_nav['association'] = 'Förening';
}
?>
<header class="pus-header">
	<div class="pus-header__assoc">
		<span class="pus-header__label">Förening</span>
		<strong><?php echo esc_html( $pus_ctx['association'] ? $pus_ctx['association']->name : 'Pingst Ung Stockholm' ); ?></strong>
	</div>
	<?php if ( $pus_ctx['association'] ) : ?>
	<nav class="pus-nav" aria-label="Portalmeny">
		<?php foreach ( $pus_nav as $pus_key => $pus_label ) : ?>
			<a href="<?php echo esc_url( PUS_Portal::page_url( $pus_key ) ); ?>" class="pus-nav__link<?php echo $pus_key === $pus_active ? ' is-active' : ''; ?>"<?php echo $pus_key === $pus_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pus_label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php endif; ?>
	<details class="pus-profile-menu">
		<summary>
			<span class="pus-avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $pus_ctx['user']->display_name, 0, 1 ) ) ); ?></span>
			<span class="pus-profile-menu__name"><?php echo esc_html( $pus_ctx['user']->display_name ); ?></span>
		</summary>
		<div class="pus-profile-menu__panel">
			<a href="<?php echo esc_url( PUS_Portal::page_url( 'profile' ) ); ?>">Min profil</a>
			<?php if ( current_user_can( 'pus_manage' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=pus-portal' ) ); ?>">Styrelsens vy</a>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pus_logout">
				<?php wp_nonce_field( 'pus_logout' ); ?>
				<button type="submit" class="pus-linkbtn">Logga ut</button>
			</form>
		</div>
	</details>
</header>
