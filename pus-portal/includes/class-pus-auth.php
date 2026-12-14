<?php
/**
 * Passwordless login: e-mail + six-digit one-time code.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Authentication.
 */
class PUS_Auth {

	const CODE_TTL      = 600; // 10 minutes.
	const MAX_ATTEMPTS  = 5;
	const MAX_PER_EMAIL = 5;   // Codes per e-mail per hour.
	const MAX_PER_IP    = 20;  // Code requests per IP per hour.

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_nopriv_pus_request_code', array( __CLASS__, 'handle_request_code' ) );
		add_action( 'admin_post_pus_request_code', array( __CLASS__, 'handle_request_code' ) );
		add_action( 'admin_post_nopriv_pus_verify_code', array( __CLASS__, 'handle_verify_code' ) );
		add_action( 'admin_post_pus_verify_code', array( __CLASS__, 'handle_verify_code' ) );
		add_action( 'admin_post_pus_logout', array( __CLASS__, 'handle_logout' ) );
		add_action( 'admin_init', array( __CLASS__, 'block_admin_for_members' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_admin_bar' ) );
	}

	/**
	 * Whether a user may log in to the portal.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function can_use_portal( $user ) {
		return $user && ( PUS_Data::user_association_id( $user->ID ) > 0 || user_can( $user, 'pus_manage' ) );
	}

	/**
	 * Hash a code bound to an e-mail.
	 *
	 * @param string $email E-mail.
	 * @param string $code  Code.
	 * @return string
	 */
	private static function hash( $email, $code ) {
		return hash_hmac( 'sha256', strtolower( $email ) . '|' . $code, wp_salt( 'auth' ) );
	}

	/**
	 * Client IP for rate limiting.
	 *
	 * @return string
	 */
	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	/**
	 * Step 1: request a code. Same response whether or not the address exists.
	 */
	public static function handle_request_code() {
		check_admin_referer( 'pus_request_code' );
		$email = isset( $_POST['email'] ) ? strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : '';
		if ( ! is_email( $email ) ) {
			PUS_Portal::redirect( 'login', array( 'pus_msg' => 'invalid_email' ) );
		}

		$ip_key = 'pus_ip_' . md5( self::ip() );
		$ip_n   = (int) get_transient( $ip_key );
		if ( $ip_n >= self::MAX_PER_IP ) {
			PUS_Portal::redirect( 'login', array( 'pus_msg' => 'rate_limited' ) );
		}
		set_transient( $ip_key, $ip_n + 1, HOUR_IN_SECONDS );

		$user = get_user_by( 'email', $email );
		if ( self::can_use_portal( $user ) && self::recent_count( $email ) < self::MAX_PER_EMAIL ) {
			self::issue_code( $email );
		}

		PUS_Portal::redirect(
			'login',
			array(
				'step'  => 'code',
				'email' => rawurlencode( $email ),
			)
		);
	}

	/**
	 * Number of codes issued for an e-mail in the last hour.
	 *
	 * @param string $email E-mail.
	 * @return int
	 */
	private static function recent_count( $email ) {
		global $wpdb;
		$table = PUS_Install::table( 'login_codes' );
		$since = gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE email = %s AND created_at > %s", $email, $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Create, store (hashed) and send a code. Earlier codes for the address are invalidated.
	 *
	 * @param string $email E-mail.
	 */
	private static function issue_code( $email ) {
		global $wpdb;
		$table = PUS_Install::table( 'login_codes' );
		$code  = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );

		$wpdb->update( $table, array( 'used' => 1 ), array( 'email' => $email, 'used' => 0 ), array( '%d' ), array( '%s', '%d' ) );
		$wpdb->insert(
			$table,
			array(
				'email'      => $email,
				'code_hash'  => self::hash( $email, $code ),
				'attempts'   => 0,
				'used'       => 0,
				'expires_at' => gmdate( 'Y-m-d H:i:s', time() + self::CODE_TTL ),
				'created_at' => PUS_Data::now(),
			),
			array( '%s', '%s', '%d', '%d', '%s', '%s' )
		);
		// Clean up old rows.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		PUS_Mail::login_code( $email, $code );

		if ( self::dev_mode() ) {
			set_transient( 'pus_dev_code_' . md5( $email ), $code, self::CODE_TTL );
		}
	}

	/**
	 * Dev mode shows the code on screen. Only on local/development environments (LocalWP sets "local").
	 *
	 * @return bool
	 */
	public static function dev_mode() {
		return in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	/**
	 * Step 2: verify the code and log in.
	 */
	public static function handle_verify_code() {
		global $wpdb;
		check_admin_referer( 'pus_verify_code' );
		$email = isset( $_POST['email'] ) ? strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : '';
		$code  = isset( $_POST['code'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
		$back  = array(
			'step'  => 'code',
			'email' => rawurlencode( $email ),
		);

		$table = PUS_Install::table( 'login_codes' );
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE email = %s AND used = 0 AND expires_at > %s ORDER BY id DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$email,
				PUS_Data::now()
			)
		);

		if ( ! $row || (int) $row->attempts >= self::MAX_ATTEMPTS ) {
			PUS_Portal::redirect( 'login', array( 'pus_msg' => 'code_expired' ) );
		}

		if ( 6 !== strlen( $code ) || ! hash_equals( $row->code_hash, self::hash( $email, $code ) ) ) {
			$attempts = (int) $row->attempts + 1;
			$wpdb->update( $table, array( 'attempts' => $attempts ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );
			if ( $attempts >= self::MAX_ATTEMPTS ) {
				PUS_Portal::redirect( 'login', array( 'pus_msg' => 'code_expired' ) );
			}
			PUS_Portal::redirect( 'login', $back + array( 'pus_msg' => 'code_wrong' ) );
		}

		$wpdb->update( $table, array( 'used' => 1 ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );
		delete_transient( 'pus_dev_code_' . md5( $email ) );

		$user = get_user_by( 'email', $email );
		if ( ! self::can_use_portal( $user ) ) {
			PUS_Portal::redirect( 'login', array( 'pus_msg' => 'code_expired' ) );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );

		if ( ! PUS_Data::user_association_id( $user->ID ) && user_can( $user, 'pus_manage' ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=pus-portal' ) );
			exit;
		}
		PUS_Portal::redirect( 'dashboard' );
	}

	/**
	 * Log out.
	 */
	public static function handle_logout() {
		check_admin_referer( 'pus_logout' );
		wp_logout();
		PUS_Portal::redirect( 'login', array( 'pus_msg' => 'logged_out' ) );
	}

	/**
	 * Members (not board/admins) never see wp-admin.
	 */
	public static function block_admin_for_members() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		global $pagenow;
		if ( 'admin-post.php' === $pagenow ) {
			return;
		}
		if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'pus_manage' ) ) {
			wp_safe_redirect( PUS_Portal::page_url( 'dashboard' ) );
			exit;
		}
	}

	/**
	 * Hide the admin bar for plain members.
	 *
	 * @param bool $show Show admin bar.
	 * @return bool
	 */
	public static function hide_admin_bar( $show ) {
		if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'pus_manage' ) ) {
			return false;
		}
		return $show;
	}
}
