<?php
/**
 * Menu item form for a member action.
 *
 * @package PusPortal
 * @var array $args user_id, do, label, confirm (optional), action and association_id (optional, board).
 */

defined( 'ABSPATH' ) || exit;

$pus_action = isset( $args['action'] ) ? $args['action'] : 'pus_member_action';
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"<?php echo ! empty( $args['confirm'] ) ? ' data-confirm="' . esc_attr( $args['confirm'] ) . '"' : ''; ?>>
	<input type="hidden" name="action" value="<?php echo esc_attr( $pus_action ); ?>">
	<?php if ( ! empty( $args['association_id'] ) ) : ?>
		<input type="hidden" name="association_id" value="<?php echo (int) $args['association_id']; ?>">
	<?php endif; ?>
	<input type="hidden" name="user_id" value="<?php echo (int) $args['user_id']; ?>">
	<input type="hidden" name="do" value="<?php echo esc_attr( $args['do'] ); ?>">
	<?php wp_nonce_field( $pus_action ); ?>
	<button type="submit" class="pus-menu__item<?php echo 'remove' === $args['do'] ? ' pus-menu__item--danger' : ''; ?>"><?php echo esc_html( $args['label'] ); ?></button>
</form>
