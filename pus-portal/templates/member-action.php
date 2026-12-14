<?php
/**
 * Small form button for a member action.
 *
 * @package PusPortal
 * @var array $args user_id, do, label, confirm (optional).
 */

defined( 'ABSPATH' ) || exit;
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pus-inline-form"<?php echo ! empty( $args['confirm'] ) ? ' data-confirm="' . esc_attr( $args['confirm'] ) . '"' : ''; ?>>
	<input type="hidden" name="action" value="pus_member_action">
	<input type="hidden" name="user_id" value="<?php echo (int) $args['user_id']; ?>">
	<input type="hidden" name="do" value="<?php echo esc_attr( $args['do'] ); ?>">
	<?php wp_nonce_field( 'pus_member_action' ); ?>
	<button type="submit" class="pus-linkbtn<?php echo 'remove' === $args['do'] ? ' pus-linkbtn--danger' : ''; ?>"><?php echo esc_html( $args['label'] ); ?></button>
</form>
