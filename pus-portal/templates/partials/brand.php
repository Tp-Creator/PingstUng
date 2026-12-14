<?php
/**
 * Brand mark: the site icon if set, otherwise a "PU" mark.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

$pus_icon = get_site_icon_url( 64 );
$pus_href = is_user_logged_in() ? PUS_Portal::page_url( 'dashboard' ) : PUS_Portal::page_url( 'login' );
?>
<a class="pus-brand" href="<?php echo esc_url( $pus_href ); ?>">
	<?php if ( $pus_icon ) : ?>
		<img class="pus-brand__mark pus-brand__mark--img" src="<?php echo esc_url( $pus_icon ); ?>" alt="" width="36" height="36">
	<?php else : ?>
		<span class="pus-brand__mark" aria-hidden="true">PU</span>
	<?php endif; ?>
	<span class="pus-brand__text">
		<strong>Pingst Ung Stockholm</strong>
		<span>Ansökningsportal</span>
	</span>
</a>
