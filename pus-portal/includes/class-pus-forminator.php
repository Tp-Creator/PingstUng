<?php
/**
 * Forminator integration: a submission of a form linked to an application type becomes an application.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Forminator bridge.
 */
class PUS_Forminator {

	/**
	 * Application created during the current request.
	 *
	 * @var int
	 */
	private static $created_id = 0;

	/**
	 * Hooks (only if Forminator runs).
	 */
	public static function init() {
		add_filter( 'forminator_custom_form_submit_errors', array( __CLASS__, 'require_member' ), 10, 2 );
		add_filter( 'forminator_custom_form_invalid_form_message', array( __CLASS__, 'invalid_message' ), 10, 2 );
		add_action( 'forminator_custom_form_submit_before_set_fields', array( __CLASS__, 'on_submit' ), 10, 3 );
		add_filter( 'forminator_form_ajax_submit_response', array( __CLASS__, 'redirect_response' ), 20, 2 );
		add_filter( 'forminator_form_submit_response', array( __CLASS__, 'redirect_response' ), 20, 2 );
	}

	/**
	 * Whether the current user can submit applications.
	 *
	 * @return bool
	 */
	private static function current_user_ok() {
		return is_user_logged_in() && PUS_Data::user_association_id( get_current_user_id() ) > 0;
	}

	/**
	 * Block linked forms for users without an association.
	 *
	 * @param array $errors  Errors.
	 * @param int   $form_id Form ID.
	 * @return array
	 */
	public static function require_member( $errors, $form_id ) {
		if ( PUS_Types::type_for_form( $form_id ) && ! self::current_user_ok() ) {
			$errors[] = array( 'pus-login' => 'Du måste vara inloggad i portalen för att skicka ansökan.' );
		}
		return $errors;
	}

	/**
	 * Clear message for blocked submissions.
	 *
	 * @param string $message Message.
	 * @param int    $form_id Form ID.
	 * @return string
	 */
	public static function invalid_message( $message, $form_id ) {
		if ( PUS_Types::type_for_form( $form_id ) && ! self::current_user_ok() ) {
			return 'Du måste vara inloggad i portalen för att skicka ansökan.';
		}
		return $message;
	}

	/**
	 * Flatten a Forminator value to text.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function to_text( $value ) {
		if ( is_array( $value ) ) {
			$parts = array();
			array_walk_recursive(
				$value,
				static function ( $leaf ) use ( &$parts ) {
					if ( is_scalar( $leaf ) && '' !== trim( (string) $leaf ) ) {
						$parts[] = (string) $leaf;
					}
				}
			);
			return implode( ', ', $parts );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Create the application from the submission.
	 *
	 * @param object $entry      Forminator_Form_Entry_Model.
	 * @param int    $form_id    Form ID.
	 * @param array  $field_data Submitted field data.
	 */
	public static function on_submit( $entry, $form_id, $field_data ) {
		$type = PUS_Types::type_for_form( $form_id );
		if ( ! $type || ! self::current_user_ok() ) {
			return;
		}
		if ( ! empty( $entry->is_spam ) || ! empty( $entry->draft_id ) || ! empty( $entry->updating_entry ) || ( isset( $entry->status ) && 'active' !== $entry->status ) ) {
			return;
		}

		$user_id      = get_current_user_id();
		$ctx          = PUS_Portal::context();
		$title_field  = (string) get_post_meta( $type->ID, '_pus_title_field', true );
		$amount_field = (string) get_post_meta( $type->ID, '_pus_amount_field', true );
		$skip_types   = array( 'hidden', 'captcha', 'html', 'section', 'page-break', 'stripe', 'paypal', 'password' );

		$fields = array();
		$files  = array();
		$title  = '';
		$amount = 0;

		foreach ( (array) $field_data as $item ) {
			if ( empty( $item['name'] ) || 0 === strpos( $item['name'], '_' ) ) {
				continue;
			}
			$name       = (string) $item['name'];
			$field_type = isset( $item['field_type'] ) ? (string) $item['field_type'] : strtok( $name, '-' );
			if ( in_array( $field_type, $skip_types, true ) ) {
				continue;
			}
			$label = isset( $item['field_array']['field_label'] ) && '' !== $item['field_array']['field_label'] ? wp_strip_all_tags( $item['field_array']['field_label'] ) : $name;
			$value = isset( $item['value'] ) ? $item['value'] : '';

			if ( 'upload' === $field_type || ( is_array( $value ) && isset( $value['file'] ) ) ) {
				$file = is_array( $value ) && isset( $value['file'] ) ? $value['file'] : array();
				if ( ! empty( $file['file_path'] ) ) {
					foreach ( (array) $file['file_path'] as $path ) {
						$files[] = $path;
					}
				}
				continue;
			}

			$text = self::to_text( $value );
			if ( $name === $title_field ) {
				$title = $text;
			}
			if ( $name === $amount_field ) {
				$amount = PUS_Data::parse_amount( $text );
			}
			if ( '' !== $text ) {
				$fields[] = array(
					'label' => $label,
					'value' => $text,
				);
			}
		}

		self::$created_id = PUS_Data::create_application(
			array(
				'association_id' => PUS_Data::user_association_id( $user_id ),
				'type_id'        => $type->ID,
				'user_id'        => $user_id,
				'title'          => $title ? $title : $type->post_title,
				'amount'         => $amount,
				'data'           => array(
					'fields'   => $fields,
					'snapshot' => $ctx ? PUS_Portal::snapshot( $ctx ) : array(),
				),
				'source'         => 'forminator',
				'source_ref'     => isset( $entry->entry_id ) ? (int) $entry->entry_id : 0,
			)
		);

		// Move uploads into protected storage. Forminator's public copy is deleted afterwards
		// (only inside its own upload folder) so attachments are never publicly reachable.
		$delete_original = (bool) apply_filters( 'pus_forminator_delete_original', true );
		$public_root     = function_exists( 'forminator_upload_root' ) ? wp_normalize_path( (string) forminator_upload_root() ) : '';
		foreach ( $files as $path ) {
			$path = wp_normalize_path( (string) $path );
			if ( ! $path || ! is_readable( $path ) ) {
				continue;
			}
			// Forminator prefixes stored names with a random 12-character token.
			$original = preg_replace( '/^[A-Za-z0-9]{12}-/', '', wp_basename( $path ) );
			$stored   = PUS_Files::store( $path, $original, (int) filesize( $path ), false );
			if ( is_wp_error( $stored ) ) {
				continue;
			}
			if ( $delete_original && $public_root && 0 === strpos( $path, trailingslashit( $public_root ) ) && false === strpos( $path, '..' ) ) {
				wp_delete_file( $path );
			}
			PUS_Data::add_attachment(
				array(
					'application_id' => self::$created_id,
					'user_id'        => $user_id,
					'original_name'  => $original,
					'stored_name'    => $stored['stored_name'],
					'mime'           => $stored['mime'],
					'size'           => $stored['size'],
				)
			);
		}

		$app = PUS_Data::get_application( self::$created_id );
		PUS_Mail::status_changed( $app, PUS_Statuses::SUBMITTED );
		PUS_Mail::board_notice( $app, 'new' );
	}

	/**
	 * Send the user to the new application after a successful submission.
	 *
	 * @param array $response Response.
	 * @param int   $form_id  Form ID.
	 * @return array
	 */
	public static function redirect_response( $response, $form_id ) {
		if ( self::$created_id && is_array( $response ) && ! empty( $response['success'] ) && PUS_Types::type_for_form( $form_id ) ) {
			$response['url']    = add_query_arg( 'pus_msg', 'submitted', PUS_Portal::application_url( self::$created_id ) );
			$response['behav']  = 'behaviour-redirect';
			$response['newtab'] = 'sametab';
		}
		return $response;
	}
}
