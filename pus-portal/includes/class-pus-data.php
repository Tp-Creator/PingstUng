<?php
/**
 * Data access for associations, members, applications, history and attachments.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Data layer. All dates are stored in UTC.
 */
class PUS_Data {

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Current UTC time in MySQL format.
	 *
	 * @return string
	 */
	public static function now() {
		return current_time( 'mysql', true );
	}

	/**
	 * Format a UTC MySQL date in site time.
	 *
	 * @param string $utc    UTC date.
	 * @param bool   $with_time Include time.
	 * @return string
	 */
	public static function format_date( $utc, $with_time = false ) {
		if ( empty( $utc ) ) {
			return '';
		}
		return get_date_from_gmt( $utc, $with_time ? 'Y-m-d H:i' : 'Y-m-d' );
	}

	/**
	 * Format whole kronor, e.g. "14 000 kr".
	 *
	 * @param int $amount Amount in kronor.
	 * @return string
	 */
	public static function format_amount( $amount ) {
		return number_format( (int) $amount, 0, ',', "\u{00A0}" ) . "\u{00A0}kr";
	}

	/**
	 * Parse a user-entered amount ("14 000", "14000 kr") into whole kronor.
	 *
	 * @param mixed $raw Raw value.
	 * @return int
	 */
	public static function parse_amount( $raw ) {
		$raw = is_scalar( $raw ) ? (string) $raw : '';
		$raw = preg_replace( '/[,.]\d{1,2}\s*(kr)?\s*$/i', '', trim( $raw ) ); // Drop öre.
		$num = preg_replace( '/\D/', '', $raw );
		return '' === $num ? 0 : min( (int) $num, 100000000 );
	}

	/* ------------------------------------------------------------------
	 * Associations
	 * ------------------------------------------------------------------ */

	/**
	 * Get one association.
	 *
	 * @param int $id Association ID.
	 * @return object|null
	 */
	public static function get_association( $id ) {
		global $wpdb;
		$table = PUS_Install::table( 'associations' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * All associations ordered by name.
	 *
	 * @return object[]
	 */
	public static function get_associations() {
		global $wpdb;
		$table = PUS_Install::table( 'associations' );
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY name ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Create an association.
	 *
	 * @param string $name         Name.
	 * @param string $bank_account Bankgiro/postgiro.
	 * @return int New ID.
	 */
	public static function create_association( $name, $bank_account = '' ) {
		global $wpdb;
		$wpdb->insert(
			PUS_Install::table( 'associations' ),
			array(
				'name'         => $name,
				'bank_account' => $bank_account,
				'created_at'   => self::now(),
				'updated_at'   => self::now(),
			),
			array( '%s', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Update association name and bank account.
	 *
	 * @param int    $id           Association ID.
	 * @param string $name         Name.
	 * @param string $bank_account Bankgiro/postgiro.
	 */
	public static function update_association( $id, $name, $bank_account ) {
		global $wpdb;
		$wpdb->update(
			PUS_Install::table( 'associations' ),
			array(
				'name'         => $name,
				'bank_account' => $bank_account,
				'updated_at'   => self::now(),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	/* ------------------------------------------------------------------
	 * Members (WordPress users with meta)
	 * ------------------------------------------------------------------ */

	/**
	 * Association ID of a user (0 if none).
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	public static function user_association_id( $user_id ) {
		return (int) get_user_meta( $user_id, 'pus_association_id', true );
	}

	/**
	 * Whether the user is an admin of their association.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_assoc_admin( $user_id ) {
		return self::user_association_id( $user_id ) > 0 && '1' === (string) get_user_meta( $user_id, 'pus_assoc_admin', true );
	}

	/**
	 * Members of an association.
	 *
	 * @param int $association_id Association ID.
	 * @return WP_User[]
	 */
	public static function get_members( $association_id ) {
		return get_users(
			array(
				'meta_key'   => 'pus_association_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
				'meta_value' => (int) $association_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value
				'orderby'    => 'display_name',
				'order'      => 'ASC',
			)
		);
	}

	/**
	 * Number of admins in an association.
	 *
	 * @param int $association_id Association ID.
	 * @return int
	 */
	public static function count_admins( $association_id ) {
		$count = 0;
		foreach ( self::get_members( $association_id ) as $member ) {
			if ( self::is_assoc_admin( $member->ID ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Maximum number of admins per association.
	 *
	 * @return int
	 */
	public static function max_admins() {
		return (int) apply_filters( 'pus_max_assoc_admins', 2 );
	}

	/**
	 * Add a member to an association. Creates the WordPress user if needed.
	 *
	 * @param int    $association_id Association ID.
	 * @param string $name           Display name.
	 * @param string $email          E-mail.
	 * @param string $phone          Phone.
	 * @param bool   $is_admin       Make association admin.
	 * @return int|WP_Error User ID.
	 */
	public static function add_member( $association_id, $name, $email, $phone = '', $is_admin = false ) {
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'pus_email', 'Ange en giltig mejladress.' );
		}
		if ( '' === trim( $name ) ) {
			return new WP_Error( 'pus_name', 'Ange ett namn.' );
		}
		if ( $is_admin && self::count_admins( $association_id ) >= self::max_admins() ) {
			return new WP_Error( 'pus_admins', sprintf( 'En förening kan ha högst %d admins.', self::max_admins() ) );
		}

		$user = get_user_by( 'email', $email );
		if ( $user ) {
			$current = self::user_association_id( $user->ID );
			if ( $current && $current !== (int) $association_id ) {
				return new WP_Error( 'pus_other_assoc', 'Personen är redan medlem i en annan förening. En person kan bara tillhöra en förening.' );
			}
			if ( $current === (int) $association_id ) {
				return new WP_Error( 'pus_exists', 'Personen är redan medlem i föreningen.' );
			}
			$user_id = $user->ID;
			if ( empty( $user->roles ) ) {
				$user->set_role( 'pus_member' );
			} elseif ( ! in_array( 'pus_member', $user->roles, true ) ) {
				$user->add_role( 'pus_member' );
			}
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $name,
				)
			);
		} else {
			$login = sanitize_user( strstr( $email, '@', true ), true );
			$login = $login ? $login : 'medlem';
			$base  = $login;
			$i     = 1;
			while ( username_exists( $login ) ) {
				$login = $base . ( ++$i );
			}
			$user_id = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 32, true, true ),
					'display_name' => $name,
					'first_name'   => $name,
					'role'         => 'pus_member',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				return $user_id;
			}
			update_user_meta( $user_id, 'show_admin_bar_front', 'false' );
		}

		update_user_meta( $user_id, 'pus_association_id', (int) $association_id );
		update_user_meta( $user_id, 'pus_assoc_admin', $is_admin ? '1' : '0' );
		update_user_meta( $user_id, 'pus_phone', $phone );
		return (int) $user_id;
	}

	/**
	 * Remove a member from their association. The user record is kept so history keeps names.
	 *
	 * @param int $user_id User ID.
	 * @return true|WP_Error
	 */
	public static function remove_member( $user_id ) {
		$association_id = self::user_association_id( $user_id );
		if ( ! $association_id ) {
			return new WP_Error( 'pus_not_member', 'Personen är inte medlem.' );
		}
		if ( self::is_assoc_admin( $user_id ) && self::count_admins( $association_id ) <= 1 ) {
			return new WP_Error( 'pus_last_admin', 'Den sista admin i en förening kan inte tas bort. Gör någon annan till admin först.' );
		}
		delete_user_meta( $user_id, 'pus_association_id' );
		delete_user_meta( $user_id, 'pus_assoc_admin' );
		$user = get_userdata( $user_id );
		if ( $user && in_array( 'pus_member', $user->roles, true ) ) {
			$user->remove_role( 'pus_member' );
		}
		self::invalidate_sessions( $user_id );
		return true;
	}

	/**
	 * Set or unset association admin.
	 *
	 * @param int  $user_id  User ID.
	 * @param bool $is_admin Admin flag.
	 * @return true|WP_Error
	 */
	public static function set_admin( $user_id, $is_admin ) {
		$association_id = self::user_association_id( $user_id );
		if ( ! $association_id ) {
			return new WP_Error( 'pus_not_member', 'Personen är inte medlem.' );
		}
		$currently = self::is_assoc_admin( $user_id );
		if ( $is_admin && ! $currently && self::count_admins( $association_id ) >= self::max_admins() ) {
			return new WP_Error( 'pus_admins', sprintf( 'En förening kan ha högst %d admins.', self::max_admins() ) );
		}
		if ( ! $is_admin && $currently && self::count_admins( $association_id ) <= 1 ) {
			return new WP_Error( 'pus_last_admin', 'Föreningen måste ha minst en admin.' );
		}
		update_user_meta( $user_id, 'pus_assoc_admin', $is_admin ? '1' : '0' );
		return true;
	}

	/**
	 * Log a user out everywhere.
	 *
	 * @param int $user_id User ID.
	 */
	public static function invalidate_sessions( $user_id ) {
		if ( class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		}
	}

	/* ------------------------------------------------------------------
	 * Applications
	 * ------------------------------------------------------------------ */

	/**
	 * Create an application. Status goes Skickad → Väntar på review automatically.
	 *
	 * @param array $args association_id, type_id, user_id, title, amount, data (array), source, source_ref.
	 * @return int Application ID.
	 */
	public static function create_application( array $args ) {
		global $wpdb;
		$user = get_userdata( (int) $args['user_id'] );
		$now  = self::now();
		$wpdb->insert(
			PUS_Install::table( 'applications' ),
			array(
				'association_id' => (int) $args['association_id'],
				'type_id'        => (int) $args['type_id'],
				'user_id'        => (int) $args['user_id'],
				'applicant_name' => $user ? $user->display_name : '',
				'title'          => (string) $args['title'],
				'amount'         => (int) $args['amount'],
				'status'         => PUS_Statuses::REVIEW,
				'status_message' => '',
				'archived'       => 0,
				'data'           => wp_json_encode( isset( $args['data'] ) ? $args['data'] : array() ),
				'source'         => isset( $args['source'] ) ? $args['source'] : 'builtin',
				'source_ref'     => isset( $args['source_ref'] ) ? (int) $args['source_ref'] : 0,
				'created_at'     => $now,
				'updated_at'     => $now,
			),
			array( '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
		);
		$id = (int) $wpdb->insert_id;
		self::add_history( $id, (int) $args['user_id'], 'created', PUS_Statuses::SUBMITTED, '' );
		self::add_history( $id, 0, 'status', PUS_Statuses::REVIEW, '' );
		return $id;
	}

	/**
	 * Get one application with decoded data.
	 *
	 * @param int $id Application ID.
	 * @return object|null
	 */
	public static function get_application( $id ) {
		global $wpdb;
		$table = PUS_Install::table( 'applications' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $row ) {
			$decoded   = json_decode( (string) $row->data, true );
			$row->data = is_array( $decoded ) ? $decoded : array();
		}
		return $row;
	}

	/**
	 * Applications for an association. Supplement requests are listed first.
	 *
	 * @param int  $association_id Association ID.
	 * @param bool $archived       Archived or active.
	 * @return object[]
	 */
	public static function get_association_applications( $association_id, $archived = false ) {
		global $wpdb;
		$table = PUS_Install::table( 'applications' );
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE association_id = %d AND archived = %d ORDER BY CASE WHEN status = %s THEN 0 ELSE 1 END, updated_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$association_id,
				$archived ? 1 : 0,
				PUS_Statuses::SUPPLEMENT
			)
		);
	}

	/**
	 * Key figures for the overview page.
	 *
	 * @param int $association_id Association ID.
	 * @return array{active:int, in_review:int, action:int, approved:int, paid_year:int}
	 */
	public static function association_stats( $association_id ) {
		$stats = array(
			'active'    => 0,
			'in_review' => 0,
			'action'    => 0,
			'approved'  => 0,
			'paid_year' => 0,
		);
		$year  = gmdate( 'Y' );
		foreach ( array( false, true ) as $archived ) {
			foreach ( self::get_association_applications( $association_id, $archived ) as $app ) {
				if ( ! $archived ) {
					++$stats['active'];
					if ( in_array( $app->status, array( PUS_Statuses::SUBMITTED, PUS_Statuses::REVIEW ), true ) ) {
						++$stats['in_review'];
					}
					if ( PUS_Statuses::SUPPLEMENT === $app->status ) {
						++$stats['action'];
					}
					if ( PUS_Statuses::APPROVED === $app->status ) {
						$stats['approved'] += (int) $app->amount;
					}
				}
				if ( PUS_Statuses::PAID === $app->status && 0 === strpos( (string) $app->updated_at, $year ) ) {
					$stats['paid_year'] += (int) $app->amount;
				}
			}
		}
		return $stats;
	}

	/**
	 * All applications for the board, optionally filtered by status.
	 *
	 * @param string $status Status key or '' for all.
	 * @return object[]
	 */
	public static function get_all_applications( $status = '' ) {
		global $wpdb;
		$table = PUS_Install::table( 'applications' );
		if ( $status ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY updated_at DESC", $status ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY updated_at DESC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Change status and record history.
	 *
	 * @param int    $id      Application ID.
	 * @param string $status  New status.
	 * @param string $message Motivation / what is missing (shown to applicant).
	 * @param int    $user_id Acting user.
	 * @return bool
	 */
	public static function set_status( $id, $status, $message, $user_id ) {
		global $wpdb;
		if ( ! PUS_Statuses::is_valid( $status ) ) {
			return false;
		}
		$wpdb->update(
			PUS_Install::table( 'applications' ),
			array(
				'status'         => $status,
				'status_message' => $message,
				'updated_at'     => self::now(),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
		self::add_history( $id, $user_id, 'status', $status, $message );
		return true;
	}

	/**
	 * Mark an application as archived (flag, not a status).
	 *
	 * @param int $id      Application ID.
	 * @param int $user_id Acting user.
	 */
	public static function archive( $id, $user_id ) {
		global $wpdb;
		$wpdb->update(
			PUS_Install::table( 'applications' ),
			array(
				'archived'   => 1,
				'updated_at' => self::now(),
			),
			array( 'id' => $id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
		self::add_history( $id, $user_id, 'archived', '', '' );
	}

	/**
	 * Touch updated_at.
	 *
	 * @param int $id Application ID.
	 */
	public static function touch( $id ) {
		global $wpdb;
		$wpdb->update( PUS_Install::table( 'applications' ), array( 'updated_at' => self::now() ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	/**
	 * Permanently delete an application, its history and its files.
	 *
	 * @param int $id Application ID.
	 */
	public static function delete_application( $id ) {
		global $wpdb;
		foreach ( self::get_attachments( $id ) as $att ) {
			PUS_Files::delete_stored( $att->stored_name );
		}
		$wpdb->delete( PUS_Install::table( 'attachments' ), array( 'application_id' => $id ), array( '%d' ) );
		$wpdb->delete( PUS_Install::table( 'history' ), array( 'application_id' => $id ), array( '%d' ) );
		$wpdb->delete( PUS_Install::table( 'applications' ), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Whether a user may view an application.
	 *
	 * @param object $application Application row.
	 * @param int    $user_id     User ID.
	 * @return bool
	 */
	public static function can_view( $application, $user_id ) {
		if ( ! $application || ! $user_id ) {
			return false;
		}
		if ( user_can( $user_id, 'pus_manage' ) ) {
			return true;
		}
		$association_id = self::user_association_id( $user_id );
		return $association_id > 0 && (int) $application->association_id === $association_id;
	}

	/* ------------------------------------------------------------------
	 * History
	 * ------------------------------------------------------------------ */

	/**
	 * Add a history entry.
	 *
	 * @param int    $application_id Application ID.
	 * @param int    $user_id        Acting user (0 = system).
	 * @param string $event          created|status|supplement|archived.
	 * @param string $status         Status at the event.
	 * @param string $message        Message.
	 * @return int History ID.
	 */
	public static function add_history( $application_id, $user_id, $event, $status, $message ) {
		global $wpdb;
		$wpdb->insert(
			PUS_Install::table( 'history' ),
			array(
				'application_id' => $application_id,
				'user_id'        => $user_id,
				'event'          => $event,
				'status'         => $status,
				'message'        => $message,
				'created_at'     => self::now(),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * History for an application, oldest first.
	 *
	 * @param int  $application_id Application ID.
	 * @param bool $include_notes Include internal board notes (never shown to applicants).
	 * @return object[]
	 */
	public static function get_history( $application_id, $include_notes = false ) {
		global $wpdb;
		$table = PUS_Install::table( 'history' );
		if ( $include_notes ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE application_id = %d ORDER BY id ASC", $application_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE application_id = %d AND event <> 'note' ORDER BY id ASC", $application_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Latest history entries across all applications, with application title and association.
	 *
	 * @param int $limit Max rows.
	 * @return object[]
	 */
	public static function get_recent_history( $limit = 8 ) {
		global $wpdb;
		$history = PUS_Install::table( 'history' );
		$apps    = PUS_Install::table( 'applications' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT h.*, a.title, a.association_id FROM {$history} h INNER JOIN {$apps} a ON a.id = h.application_id ORDER BY h.id DESC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Mark a join request as handled.
	 *
	 * @param int $id Request ID.
	 */
	public static function mark_request_handled( $id ) {
		global $wpdb;
		$wpdb->update( PUS_Install::table( 'join_requests' ), array( 'handled' => 1 ), array( 'id' => (int) $id ), array( '%d' ), array( '%d' ) );
	}

	/**
	 * One join request.
	 *
	 * @param int $id Request ID.
	 * @return object|null
	 */
	public static function get_join_request( $id ) {
		global $wpdb;
		$table = PUS_Install::table( 'join_requests' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Human-readable history line.
	 *
	 * @param object $entry History row.
	 * @return string
	 */
	public static function history_label( $entry ) {
		switch ( $entry->event ) {
			case 'created':
				return 'Ansökan skickades in';
			case 'status':
				return 'Status: ' . PUS_Statuses::label( $entry->status );
			case 'supplement':
				return 'Komplettering skickades in';
			case 'archived':
				return 'Ansökan arkiverades';
			case 'note':
				return 'Intern anteckning';
			default:
				return $entry->event;
		}
	}

	/* ------------------------------------------------------------------
	 * Attachments
	 * ------------------------------------------------------------------ */

	/**
	 * Record an attachment.
	 *
	 * @param array $args application_id, history_id, user_id, original_name, stored_name, mime, size.
	 * @return int Attachment ID.
	 */
	public static function add_attachment( array $args ) {
		global $wpdb;
		$wpdb->insert(
			PUS_Install::table( 'attachments' ),
			array(
				'application_id' => (int) $args['application_id'],
				'history_id'     => isset( $args['history_id'] ) ? (int) $args['history_id'] : 0,
				'user_id'        => (int) $args['user_id'],
				'original_name'  => $args['original_name'],
				'stored_name'    => $args['stored_name'],
				'mime'           => $args['mime'],
				'size'           => (int) $args['size'],
				'created_at'     => self::now(),
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Attachments for an application.
	 *
	 * @param int $application_id Application ID.
	 * @return object[]
	 */
	public static function get_attachments( $application_id ) {
		global $wpdb;
		$table = PUS_Install::table( 'attachments' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE application_id = %d ORDER BY id ASC", $application_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * One attachment.
	 *
	 * @param int $id Attachment ID.
	 * @return object|null
	 */
	public static function get_attachment( $id ) {
		global $wpdb;
		$table = PUS_Install::table( 'attachments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/* ------------------------------------------------------------------
	 * Join requests
	 * ------------------------------------------------------------------ */

	/**
	 * Store a request from a new association.
	 *
	 * @param array $args name, email, phone, congregation, message.
	 * @return int
	 */
	public static function create_join_request( array $args ) {
		global $wpdb;
		$wpdb->insert(
			PUS_Install::table( 'join_requests' ),
			array(
				'name'         => $args['name'],
				'email'        => $args['email'],
				'phone'        => $args['phone'],
				'congregation' => $args['congregation'],
				'message'      => $args['message'],
				'handled'      => 0,
				'created_at'   => self::now(),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * All join requests, newest first.
	 *
	 * @return object[]
	 */
	public static function get_join_requests() {
		global $wpdb;
		$table = PUS_Install::table( 'join_requests' );
		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY handled ASC, id DESC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
