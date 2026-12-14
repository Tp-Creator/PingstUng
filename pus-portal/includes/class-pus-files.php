<?php
/**
 * Protected attachments: stored outside public uploads, served only after a permission check.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * File storage.
 */
class PUS_Files {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_serve' ) );
	}

	/**
	 * Private directory. Define PUS_PRIVATE_DIR in wp-config.php to move it outside the web root.
	 *
	 * @return string
	 */
	public static function private_dir() {
		$dir = defined( 'PUS_PRIVATE_DIR' ) ? PUS_PRIVATE_DIR : WP_CONTENT_DIR . '/pus-private';
		return untrailingslashit( apply_filters( 'pus_private_dir', $dir ) );
	}

	/**
	 * Create the private directory with deny rules.
	 *
	 * @return bool
	 */
	public static function ensure_private_dir() {
		$dir = self::private_dir();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $htaccess, "# Pingst Ung portal: no direct access.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\nOptions -Indexes\n" );
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return true;
	}

	/**
	 * Allowed extensions => mime types.
	 *
	 * @return array
	 */
	public static function allowed_mimes() {
		return apply_filters(
			'pus_allowed_mimes',
			array(
				'pdf'          => 'application/pdf',
				'jpg|jpeg|jpe' => 'image/jpeg',
				'png'          => 'image/png',
				'heic'         => 'image/heic',
				'doc'          => 'application/msword',
				'docx'         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
				'xls'          => 'application/vnd.ms-excel',
				'xlsx'         => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
				'odt'          => 'application/vnd.oasis.opendocument.text',
				'ods'          => 'application/vnd.oasis.opendocument.spreadsheet',
				'txt'          => 'text/plain',
			)
		);
	}

	/**
	 * Max size per file in bytes.
	 *
	 * @return int
	 */
	public static function max_size() {
		return (int) apply_filters( 'pus_max_file_size', min( 10 * MB_IN_BYTES, wp_max_upload_size() ) );
	}

	/**
	 * Human list of allowed extensions.
	 *
	 * @return string
	 */
	public static function allowed_label() {
		return 'PDF, JPG, PNG, HEIC, Word, Excel, OpenDocument eller text. Max ' . size_format( self::max_size() ) . ' per fil.';
	}

	/**
	 * Store files from a multi-file $_FILES field.
	 *
	 * @param string $field          Field name.
	 * @param int    $application_id Application ID.
	 * @param int    $user_id        Uploader.
	 * @param int    $history_id     Related history entry.
	 * @return array{saved:int, errors:string[]}
	 */
	public static function handle_uploads( $field, $application_id, $user_id, $history_id = 0 ) {
		$result = array(
			'saved'  => 0,
			'errors' => array(),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by caller.
		if ( empty( $_FILES[ $field ] ) || ! is_array( $_FILES[ $field ]['name'] ) ) {
			return $result;
		}
		$files = $_FILES[ $field ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$count = count( $files['name'] );
		for ( $i = 0; $i < $count && $i < 10; $i++ ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $files['error'][ $i ] ) {
				continue;
			}
			$name = sanitize_file_name( wp_unslash( $files['name'][ $i ] ) );
			if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || ! is_uploaded_file( $files['tmp_name'][ $i ] ) ) {
				$result['errors'][] = sprintf( '%s kunde inte laddas upp.', $name );
				continue;
			}
			$stored = self::store( $files['tmp_name'][ $i ], $name, (int) $files['size'][ $i ], true );
			if ( is_wp_error( $stored ) ) {
				$result['errors'][] = $stored->get_error_message();
				continue;
			}
			PUS_Data::add_attachment(
				array(
					'application_id' => $application_id,
					'history_id'     => $history_id,
					'user_id'        => $user_id,
					'original_name'  => $name,
					'stored_name'    => $stored['stored_name'],
					'mime'           => $stored['mime'],
					'size'           => $stored['size'],
				)
			);
			++$result['saved'];
		}
		return $result;
	}

	/**
	 * Validate and move a file into the private directory.
	 *
	 * @param string $source        Source path.
	 * @param string $original_name Original filename.
	 * @param int    $size          Size in bytes.
	 * @param bool   $is_upload     Source is a PHP upload (move_uploaded_file) or a local file (rename/copy).
	 * @return array|WP_Error stored_name, mime, size.
	 */
	public static function store( $source, $original_name, $size, $is_upload ) {
		if ( $size <= 0 || $size > self::max_size() ) {
			return new WP_Error( 'pus_size', sprintf( '%s är för stor eller tom. Max %s.', $original_name, size_format( self::max_size() ) ) );
		}
		$check = wp_check_filetype_and_ext( $source, $original_name, self::allowed_mimes() );
		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			return new WP_Error( 'pus_type', sprintf( '%s har en filtyp som inte är tillåten.', $original_name ) );
		}
		if ( ! self::ensure_private_dir() ) {
			return new WP_Error( 'pus_dir', 'Filen kunde inte sparas. Kontakta styrelsen.' );
		}
		$subdir = gmdate( 'Y' );
		wp_mkdir_p( self::private_dir() . '/' . $subdir );
		$stored_name = $subdir . '/' . bin2hex( random_bytes( 16 ) ) . '.' . $check['ext'];
		$target      = self::private_dir() . '/' . $stored_name;
		$ok          = $is_upload ? move_uploaded_file( $source, $target ) : copy( $source, $target );
		if ( ! $ok ) {
			return new WP_Error( 'pus_move', sprintf( '%s kunde inte sparas.', $original_name ) );
		}
		return array(
			'stored_name' => $stored_name,
			'mime'        => $check['type'],
			'size'        => $size,
		);
	}

	/**
	 * Delete a stored file.
	 *
	 * @param string $stored_name Relative stored name.
	 */
	public static function delete_stored( $stored_name ) {
		$path = self::resolve( $stored_name );
		if ( $path && file_exists( $path ) ) {
			wp_delete_file( $path );
		}
	}

	/**
	 * Resolve a stored name to an absolute path inside the private dir.
	 *
	 * @param string $stored_name Relative stored name.
	 * @return string|false
	 */
	private static function resolve( $stored_name ) {
		if ( ! preg_match( '#^\d{4}/[a-f0-9]{32}\.[a-z0-9]+$#', $stored_name ) ) {
			return false;
		}
		return self::private_dir() . '/' . $stored_name;
	}

	/**
	 * Download URL with nonce.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	public static function download_url( $attachment_id ) {
		return wp_nonce_url( add_query_arg( 'pus_file', (int) $attachment_id, home_url( '/' ) ), 'pus_file_' . (int) $attachment_id );
	}

	/**
	 * Serve a file after nonce and permission checks.
	 */
	public static function maybe_serve() {
		if ( ! isset( $_GET['pus_file'] ) ) {
			return;
		}
		$id = absint( $_GET['pus_file'] );
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'pus_file_' . $id ) ) {
			wp_die( 'Länken har gått ut. Ladda om sidan och försök igen.', 'Ingen åtkomst', array( 'response' => 403 ) );
		}
		$attachment  = PUS_Data::get_attachment( $id );
		$application = $attachment ? PUS_Data::get_application( $attachment->application_id ) : null;
		if ( ! $application || ! PUS_Data::can_view( $application, get_current_user_id() ) ) {
			wp_die( 'Du har inte behörighet till filen.', 'Ingen åtkomst', array( 'response' => 403 ) );
		}
		$path = self::resolve( $attachment->stored_name );
		if ( ! $path || ! is_readable( $path ) ) {
			wp_die( 'Filen hittades inte.', 'Saknas', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . ( $attachment->mime ? $attachment->mime : 'application/octet-stream' ) );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $attachment->original_name ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}
}
