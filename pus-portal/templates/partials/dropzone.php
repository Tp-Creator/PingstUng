<?php
/**
 * File drop zone (a styled native file input; works without JavaScript).
 *
 * @package PusPortal
 * @var array $args id, help.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="pus-drop" data-pus-drop>
	<input id="<?php echo esc_attr( $args['id'] ); ?>" name="files[]" type="file" multiple class="pus-drop__input" accept=".pdf,.jpg,.jpeg,.png,.heic,.doc,.docx,.xls,.xlsx,.odt,.ods,.txt" aria-describedby="<?php echo esc_attr( $args['id'] ); ?>-help">
	<label for="<?php echo esc_attr( $args['id'] ); ?>" class="pus-drop__label">
		<span class="pus-drop__icon"><?php PUS_Icons::e( 'upload' ); ?></span>
		<span><strong>Välj filer</strong> eller dra hit dem</span>
		<span class="pus-help" id="<?php echo esc_attr( $args['id'] ); ?>-help"><?php echo esc_html( trim( $args['help'] . ' ' . PUS_Files::allowed_label() ) ); ?></span>
	</label>
	<ul class="pus-drop__list" aria-live="polite"></ul>
</div>
