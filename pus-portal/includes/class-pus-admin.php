<?php
/**
 * wp-admin side of the portal: settings, the menu entry that leads to the board view
 * (PUS_Board, in the portal) and the form handlers the board view posts to.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class PUS_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		$actions = array(
			'pus_admin_status'         => 'handle_status',
			'pus_admin_delete'         => 'handle_delete',
			'pus_admin_assoc_create'   => 'handle_assoc_create',
			'pus_admin_assoc_save'     => 'handle_assoc_save',
			'pus_admin_member_add'     => 'handle_member_add',
			'pus_admin_member_action'  => 'handle_member_action',
			'pus_admin_request_toggle' => 'handle_request_toggle',
			'pus_admin_settings'       => 'handle_settings',
		);
		foreach ( $actions as $action => $method ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		global $wpdb;
		$table = PUS_Install::table( 'applications' );
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", PUS_Statuses::REVIEW ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$badge = $count ? ' <span class="awaiting-mod">' . $count . '</span>' : '';

		$hook = add_menu_page( 'Ansökningsportal', 'Ansökningsportal' . $badge, 'pus_manage', 'pus-portal', '__return_null', 'dashicons-portfolio', 26 );
		add_submenu_page( 'pus-portal', 'Styrelsens vy', 'Styrelsens vy', 'pus_manage', 'pus-portal', '__return_null' );
		add_submenu_page( 'pus-portal', 'Inställningar', 'Inställningar', 'pus_manage', 'pus-settings', array( __CLASS__, 'page_settings' ) );
		add_action( 'load-' . $hook, array( __CLASS__, 'to_board' ) );
	}

	/**
	 * The board works in the portal: send the wp-admin menu entry (and old links) there.
	 */
	public static function to_board() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Redirect only.
		$id = isset( $_GET['application'] ) ? absint( $_GET['application'] ) : 0;
		wp_safe_redirect( $id ? PUS_Board::url( 'ansokan', array( 'id' => $id ) ) : PUS_Board::url() );
		exit;
	}

	/**
	 * Small admin CSS.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, 'pus-' ) ) {
			return;
		}
		wp_add_inline_style(
			'common',
			'.pus-badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;background:#eee}.pus-badge--review{background:#fff3c4}.pus-badge--supplement{background:#ffd9d7}.pus-badge--approved{background:#d6f5df}.pus-badge--paid{background:#cfe8ff}.pus-badge--rejected{background:#e5e5e5}.pus-admin-grid{display:grid;grid-template-columns:2fr 1fr;gap:20px}.pus-admin-grid .card{max-width:none}@media(max-width:960px){.pus-admin-grid{grid-template-columns:1fr}}.pus-admin dl{display:grid;grid-template-columns:180px 1fr;gap:6px 12px}.pus-admin dt{font-weight:600}.pus-admin dd{margin:0;white-space:pre-line}'
		);
	}

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Die unless the user may manage.
	 */
	private static function check_cap() {
		if ( ! current_user_can( 'pus_manage' ) ) {
			wp_die( 'Ingen behörighet.', 403 );
		}
	}

	/**
	 * Redirect back with a notice: to the board view in the portal, or to the settings page.
	 *
	 * @param string $page   Former admin page slug (pus-portal, pus-associations, pus-requests, pus-settings).
	 * @param array  $args   Extra args (application or association ID).
	 * @param string $notice Notice text.
	 * @param string $type   success|error.
	 */
	private static function back( $page, array $args, $notice, $type = 'success' ) {
		if ( 'pus-settings' !== $page ) {
			PUS_Portal::flash( 'error' === $type ? 'error' : 'success', $notice );
			if ( 'pus-portal' === $page ) {
				$url = empty( $args['application'] ) ? PUS_Board::url( 'ansokningar' ) : PUS_Board::url( 'ansokan', array( 'id' => (int) $args['application'] ) );
			} elseif ( 'pus-associations' === $page ) {
				$url = empty( $args['association'] ) ? PUS_Board::url( 'foreningar' ) : PUS_Board::url( 'forening', array( 'id' => (int) $args['association'] ) );
			} else {
				$url = PUS_Board::url( 'forfragningar' );
			}
			wp_safe_redirect( $url );
			exit;
		}
		set_transient(
			'pus_admin_notice_' . get_current_user_id(),
			array(
				'type' => $type,
				'text' => $notice,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Print a pending notice.
	 */
	private static function notice() {
		$key    = 'pus_admin_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( is_array( $notice ) ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( 'error' === $notice['type'] ? 'error' : 'success' ), esc_html( $notice['text'] ) );
		}
	}

	/**
	 * Hidden fields for an admin-post form.
	 *
	 * @param string $action Action.
	 */
	private static function form_fields( $action ) {
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
	}

	/**
	 * Sanitized POST text.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function post( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by callers.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/* ------------------------------------------------------------------
	 * Applications
	 * ------------------------------------------------------------------ */

	/**
	 * Save status.
	 */
	public static function handle_status() {
		self::check_cap();
		check_admin_referer( 'pus_admin_status' );
		$id      = absint( isset( $_POST['application_id'] ) ? $_POST['application_id'] : 0 );
		$status  = sanitize_key( self::post( 'status' ) );
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$app     = PUS_Data::get_application( $id );
		if ( ! $app || ! in_array( $status, PUS_Statuses::board_settable(), true ) ) {
			self::back( 'pus-portal', array(), 'Ogiltig ansökan eller status.', 'error' );
		}
		if ( in_array( $status, array( PUS_Statuses::SUPPLEMENT, PUS_Statuses::REJECTED ), true ) && '' === $message ) {
			self::back( 'pus-portal', array( 'application' => $id ), 'Skriv vad som saknas (Komplettering) eller en motivering (Avslag).', 'error' );
		}
		PUS_Data::set_status( $id, $status, $message, get_current_user_id() );
		if ( ! empty( $_POST['notify'] ) ) {
			PUS_Mail::status_changed( PUS_Data::get_application( $id ), $status );
		}
		self::back( 'pus-portal', array( 'application' => $id ), 'Status sparad: ' . PUS_Statuses::label( $status ) . '.' );
	}

	/**
	 * Permanently delete an application (site administrators only).
	 */
	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Ingen behörighet.', 403 );
		}
		check_admin_referer( 'pus_admin_delete' );
		PUS_Data::delete_application( absint( isset( $_POST['application_id'] ) ? $_POST['application_id'] : 0 ) );
		self::back( 'pus-portal', array(), 'Ansökan är raderad.' );
	}

	/* ------------------------------------------------------------------
	 * Associations and members
	 * ------------------------------------------------------------------ */

	/**
	 * Create association with first admin.
	 */
	public static function handle_assoc_create() {
		self::check_cap();
		check_admin_referer( 'pus_admin_assoc_create' );
		$name = self::post( 'name' );
		if ( '' === $name ) {
			self::back( 'pus-associations', array(), 'Ange föreningens namn.', 'error' );
		}
		$email = sanitize_email( self::post( 'admin_email' ) );
		$user  = get_user_by( 'email', $email );
		if ( $user && PUS_Data::user_association_id( $user->ID ) ) {
			self::back( 'pus-associations', array(), 'Mejladressen tillhör redan en medlem i en annan förening.', 'error' );
		}
		$id     = PUS_Data::create_association( $name, self::post( 'bank_account' ) );
		$result = PUS_Data::add_member( $id, self::post( 'admin_name' ), $email, self::post( 'admin_phone' ), true );
		if ( is_wp_error( $result ) ) {
			self::back( 'pus-associations', array( 'association' => $id ), 'Föreningen skapades men admin kunde inte läggas till: ' . $result->get_error_message(), 'error' );
		}
		if ( ! empty( $_POST['notify'] ) ) {
			PUS_Mail::new_member( $result );
		}
		if ( ! empty( $_POST['request_id'] ) ) {
			PUS_Data::mark_request_handled( absint( $_POST['request_id'] ) );
		}
		self::back( 'pus-associations', array( 'association' => $id ), 'Föreningen är skapad.' );
	}

	/**
	 * Save association.
	 */
	public static function handle_assoc_save() {
		self::check_cap();
		check_admin_referer( 'pus_admin_assoc_save' );
		$id = absint( isset( $_POST['association_id'] ) ? $_POST['association_id'] : 0 );
		$a  = PUS_Data::get_association( $id );
		if ( ! $a ) {
			self::back( 'pus-associations', array(), 'Föreningen hittades inte.', 'error' );
		}
		$bank = self::post( 'bank_account' );
		PUS_Data::update_association( $id, self::post( 'name' ) ? self::post( 'name' ) : $a->name, $bank );
		if ( $bank !== $a->bank_account ) {
			PUS_Mail::bank_changed( $id );
		}
		self::back( 'pus-associations', array( 'association' => $id ), 'Sparat.' );
	}

	/**
	 * Add member from admin.
	 */
	public static function handle_member_add() {
		self::check_cap();
		check_admin_referer( 'pus_admin_member_add' );
		$id     = absint( isset( $_POST['association_id'] ) ? $_POST['association_id'] : 0 );
		$result = PUS_Data::add_member( $id, self::post( 'name' ), self::post( 'email' ), self::post( 'phone' ), ! empty( $_POST['is_admin'] ) );
		if ( is_wp_error( $result ) ) {
			self::back( 'pus-associations', array( 'association' => $id ), $result->get_error_message(), 'error' );
		}
		if ( ! empty( $_POST['notify'] ) ) {
			PUS_Mail::new_member( $result );
		}
		self::back( 'pus-associations', array( 'association' => $id ), 'Medlemmen är tillagd.' );
	}

	/**
	 * Member action from admin.
	 */
	public static function handle_member_action() {
		self::check_cap();
		check_admin_referer( 'pus_admin_member_action' );
		$id      = absint( isset( $_POST['association_id'] ) ? $_POST['association_id'] : 0 );
		$user_id = absint( isset( $_POST['user_id'] ) ? $_POST['user_id'] : 0 );
		$do      = self::post( 'do' );
		$result  = 'remove' === $do ? PUS_Data::remove_member( $user_id ) : PUS_Data::set_admin( $user_id, 'make_admin' === $do );
		if ( is_wp_error( $result ) ) {
			self::back( 'pus-associations', array( 'association' => $id ), $result->get_error_message(), 'error' );
		}
		self::back( 'pus-associations', array( 'association' => $id ), 'Uppdaterat.' );
	}

	/* ------------------------------------------------------------------
	 * Join requests
	 * ------------------------------------------------------------------ */

	/**
	 * Toggle handled.
	 */
	public static function handle_request_toggle() {
		global $wpdb;
		self::check_cap();
		check_admin_referer( 'pus_admin_request_toggle' );
		$id    = absint( isset( $_POST['request_id'] ) ? $_POST['request_id'] : 0 );
		$table = PUS_Install::table( 'join_requests' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET handled = 1 - handled WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		self::back( 'pus-requests', array(), 'Uppdaterat.' );
	}

	/* ------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Settings page.
	 */
	public static function page_settings() {
		self::check_cap();
		$s = PUS_Mail::settings();
		echo '<div class="wrap pus-admin"><h1>Inställningar</h1>';
		self::notice();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		self::form_fields( 'pus_admin_settings' );
		printf(
			'<table class="form-table">
			<tr><th>Mejl till styrelsen</th><td><input name="board_emails" class="large-text" value="%1$s"><p class="description">Ansvariga som får mejl om nya ansökningar, kompletteringar och förfrågningar. Flera adresser separeras med komma.</p></td></tr>
			<tr><th>Avsändarnamn</th><td><input name="from_name" class="regular-text" value="%2$s"></td></tr>
			<tr><th>Avsändaradress</th><td><input type="email" name="from_email" class="regular-text" value="%3$s"><p class="description">Lämna tomt för WordPress standard. Bör vara en adress på sajtens domän och samma som i SMTP-pluginet.</p></td></tr>
			<tr><th>Kopia till förenings-admins</th><td><label><input type="checkbox" name="copy_admins" value="1"%4$s> Förenings-admins får också mejl när en ansökan ändrar status</label></td></tr>
			<tr><th>Länk till Pingst ung nationellt</th><td><input type="url" name="national_link" class="large-text" value="%5$s"><p class="description">Visas på sidan Ny förening.</p></td></tr>
			<tr><th>Visning av portalens sidor</th><td><select name="display_mode"><option value="app"%6$s>Egen layout (rekommenderas)</option><option value="theme"%7$s>Inuti temat (Divi)</option></select><p class="description">Egen layout ger portalen ett eget rent gränssnitt med sidomeny, oberoende av temat. Text du skriver på sidorna visas ovanför portalens innehåll.</p></td></tr>
			<tr><th>Huvudsajtens adress</th><td><input type="url" name="main_site_url" class="large-text" value="%8$s"><p class="description">Loggan i portalens sidhuvud länkar hit. Menyn i sidhuvudet ändrar du under <a href="%9$s">Utseende → Menyer</a> (platsen <em>Portalens sidhuvud</em>). Loggan är sajtens ikon under <a href="%10$s">Inställningar → Allmänt</a>.</p></td></tr>
			</table>',
			esc_attr( $s['board_emails'] ),
			esc_attr( $s['from_name'] ),
			esc_attr( $s['from_email'] ),
			checked( $s['copy_admins'], 1, false ),
			esc_attr( $s['national_link'] ),
			selected( $s['display_mode'], 'app', false ),
			selected( $s['display_mode'], 'theme', false ),
			esc_attr( $s['main_site_url'] ),
			esc_url( admin_url( 'nav-menus.php' ) ),
			esc_url( admin_url( 'options-general.php' ) )
		);
		echo '<p><button class="button button-primary">Spara</button></p></form>';

		echo '<h2>Portalens sidor</h2><p>Sidorna är vanliga WordPress-sidor och kan redigeras med Divi. Behåll kortkoden på varje sida.</p><table class="widefat striped" style="max-width:720px"><tbody>';
		foreach ( PUS_Install::page_definitions() as $key => $def ) {
			$pid = PUS_Portal::page_id( $key );
			printf(
				'<tr><td>%s</td><td><code>%s</code></td><td>%s</td></tr>',
				esc_html( $def[0] ),
				esc_html( $def[2] ),
				$pid ? '<a href="' . esc_url( get_permalink( $pid ) ) . '">Visa</a> · <a href="' . esc_url( get_edit_post_link( $pid ) ) . '">Redigera</a>' : 'saknas'
			);
		}
		echo '</tbody></table>';
		printf( '<p>Bilagor sparas i <code>%s</code>.</p>', esc_html( PUS_Files::private_dir() ) );
		if ( PUS_Auth::dev_mode() ) {
			echo '<h2>Testläge</h2><p>Sajten körs som lokal testmiljö. Inloggningskoder visas direkt på inloggningssidan.</p>';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			if ( isset( $_GET['pus_demo'] ) ) {
				echo '<div class="notice notice-success"><p>Demodata är skapad. Logga in på portalen som anna@demo.test.</p></div>';
			}
			if ( get_option( 'pus_demo_seeded' ) ) {
				echo '<p>Demodata finns redan.</p>';
			} else {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				self::form_fields( 'pus_demo_seed' );
				echo '<button class="button">Skapa demodata</button> <span class="description">Två föreningar, testkonton och ansökningar i alla statusar.</span></form>';
			}
		}
		echo '</div>';
	}

	/**
	 * Save settings.
	 */
	public static function handle_settings() {
		self::check_cap();
		check_admin_referer( 'pus_admin_settings' );
		$emails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', self::post( 'board_emails' ) ) ) ), 'is_email' );
		update_option(
			'pus_settings',
			array(
				'board_emails'  => implode( ', ', $emails ),
				'from_name'     => self::post( 'from_name' ),
				'from_email'    => sanitize_email( self::post( 'from_email' ) ),
				'copy_admins'   => empty( $_POST['copy_admins'] ) ? 0 : 1,
				'national_link' => esc_url_raw( self::post( 'national_link' ) ),
				'display_mode'  => 'theme' === self::post( 'display_mode' ) ? 'theme' : 'app',
				'main_site_url' => esc_url_raw( self::post( 'main_site_url' ) ),
			)
		);
		self::back( 'pus-settings', array(), 'Inställningarna är sparade.' );
	}
}
