<?php
/**
 * Minimal board view in wp-admin: applications and status, associations and members,
 * join requests, settings. The full board panel is part 2.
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

		add_menu_page( 'Ansökningsportal', 'Ansökningsportal' . $badge, 'pus_manage', 'pus-portal', array( __CLASS__, 'page_applications' ), 'dashicons-portfolio', 26 );
		add_submenu_page( 'pus-portal', 'Ansökningar', 'Ansökningar', 'pus_manage', 'pus-portal', array( __CLASS__, 'page_applications' ) );
		add_submenu_page( 'pus-portal', 'Föreningar', 'Föreningar', 'pus_manage', 'pus-associations', array( __CLASS__, 'page_associations' ) );
		add_submenu_page( 'pus-portal', 'Förfrågningar', 'Förfrågningar', 'pus_manage', 'pus-requests', array( __CLASS__, 'page_requests' ) );
		add_submenu_page( 'pus-portal', 'Inställningar', 'Inställningar', 'pus_manage', 'pus-settings', array( __CLASS__, 'page_settings' ) );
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
	 * Redirect back to an admin page with a notice.
	 *
	 * @param string $page   Page slug.
	 * @param array  $args   Extra args.
	 * @param string $notice Notice text.
	 * @param string $type   success|error.
	 */
	private static function back( $page, array $args, $notice, $type = 'success' ) {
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
	 * Applications list or detail.
	 */
	public static function page_applications() {
		self::check_cap();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( isset( $_GET['application'] ) ) {
			self::page_application_detail( absint( $_GET['application'] ) );
			return;
		}
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		// phpcs:enable
		$status = PUS_Statuses::is_valid( $status ) ? $status : '';
		$apps   = PUS_Data::get_all_applications( $status );
		$base   = admin_url( 'admin.php?page=pus-portal' );
		echo '<div class="wrap pus-admin"><h1>Ansökningar</h1>';
		self::notice();
		echo '<ul class="subsubsub"><li><a href="' . esc_url( $base ) . '"' . ( '' === $status ? ' class="current"' : '' ) . '>Alla</a> | </li>';
		$links = array();
		foreach ( PUS_Statuses::all() as $key => $def ) {
			$links[] = '<li><a href="' . esc_url( add_query_arg( 'status', $key, $base ) ) . '"' . ( $key === $status ? ' class="current"' : '' ) . '>' . esc_html( $def['label'] ) . '</a></li>';
		}
		echo implode( ' | ', $links ) . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<table class="widefat striped"><thead><tr><th>Namn</th><th>Förening</th><th>Typ</th><th>Status</th><th>Belopp</th><th>Sökande</th><th>Inskickad</th><th>Uppdaterad</th></tr></thead><tbody>';
		if ( ! $apps ) {
			echo '<tr><td colspan="8">Inga ansökningar.</td></tr>';
		}
		foreach ( $apps as $app ) {
			$assoc = PUS_Data::get_association( $app->association_id );
			printf(
				'<tr><td><a href="%1$s"><strong>%2$s</strong></a>%3$s</td><td>%4$s</td><td>%5$s</td><td><span class="pus-badge pus-badge--%6$s">%7$s</span></td><td>%8$s</td><td>%9$s</td><td>%10$s</td><td>%11$s</td></tr>',
				esc_url( add_query_arg( 'application', $app->id, $base ) ),
				esc_html( $app->title ? $app->title : '#' . $app->id ),
				$app->archived ? ' <em>(arkiverad)</em>' : '',
				esc_html( $assoc ? $assoc->name : '–' ),
				esc_html( PUS_Types::name( $app->type_id ) ),
				esc_attr( $app->status ),
				esc_html( PUS_Statuses::label( $app->status ) ),
				esc_html( PUS_Data::format_amount( $app->amount ) ),
				esc_html( $app->applicant_name ),
				esc_html( PUS_Data::format_date( $app->created_at ) ),
				esc_html( PUS_Data::format_date( $app->updated_at, true ) )
			);
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Application detail with status form.
	 *
	 * @param int $id Application ID.
	 */
	private static function page_application_detail( $id ) {
		$app = PUS_Data::get_application( $id );
		echo '<div class="wrap pus-admin">';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=pus-portal' ) ) . '">‹ Alla ansökningar</a></p>';
		if ( ! $app ) {
			echo '<h1>Ansökan hittades inte</h1></div>';
			return;
		}
		$assoc = PUS_Data::get_association( $app->association_id );
		printf( '<h1>%s <span class="pus-badge pus-badge--%s">%s</span></h1>', esc_html( $app->title ? $app->title : '#' . $app->id ), esc_attr( $app->status ), esc_html( PUS_Statuses::label( $app->status ) ) );
		self::notice();
		echo '<div class="pus-admin-grid"><div>';

		echo '<div class="card"><h2>Inskickat</h2><dl>';
		printf( '<dt>Typ</dt><dd>%s</dd><dt>Förening</dt><dd>%s</dd><dt>Sökt belopp</dt><dd>%s</dd>', esc_html( PUS_Types::name( $app->type_id ) ), esc_html( $assoc ? $assoc->name : '–' ), esc_html( PUS_Data::format_amount( $app->amount ) ) );
		$rows = array_merge(
			isset( $app->data['snapshot'] ) ? (array) $app->data['snapshot'] : array(),
			isset( $app->data['fields'] ) ? (array) $app->data['fields'] : array()
		);
		foreach ( $rows as $row ) {
			if ( isset( $row['label'], $row['value'] ) && '' !== (string) $row['value'] ) {
				printf( '<dt>%s</dt><dd>%s</dd>', esc_html( $row['label'] ), esc_html( (string) $row['value'] ) );
			}
		}
		echo '</dl></div>';

		echo '<div class="card"><h2>Bilagor</h2>';
		$atts = PUS_Data::get_attachments( $app->id );
		if ( ! $atts ) {
			echo '<p>Inga bilagor.</p>';
		} else {
			echo '<ul>';
			foreach ( $atts as $att ) {
				printf( '<li><a href="%s">%s</a> (%s, %s)</li>', esc_url( PUS_Files::download_url( $att->id ) ), esc_html( $att->original_name ), esc_html( size_format( $att->size ) ), esc_html( PUS_Data::format_date( $att->created_at ) ) );
			}
			echo '</ul>';
		}
		echo '</div>';

		echo '<div class="card"><h2>Historik</h2><ul>';
		foreach ( PUS_Data::get_history( $app->id ) as $h ) {
			$who = $h->user_id ? get_userdata( $h->user_id ) : null;
			printf(
				'<li><strong>%s</strong> %s%s%s</li>',
				esc_html( PUS_Data::format_date( $h->created_at, true ) ),
				esc_html( PUS_Data::history_label( $h ) ),
				$who ? esc_html( ' – ' . $who->display_name ) : '',
				$h->message ? '<br><em>' . nl2br( esc_html( $h->message ) ) . '</em>' : ''
			);
		}
		echo '</ul></div></div><div>';

		echo '<div class="card"><h2>Ändra status</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		self::form_fields( 'pus_admin_status' );
		echo '<input type="hidden" name="application_id" value="' . (int) $app->id . '"><p><select name="status">';
		foreach ( PUS_Statuses::board_settable() as $key ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $key, $app->status, false ), esc_html( PUS_Statuses::label( $key ) ) );
		}
		echo '</select></p><p><label>Meddelande till föreningen<br><textarea name="message" rows="5" class="large-text" placeholder="Vad saknas (Komplettering) eller motivering (Avslag)"></textarea></label></p>';
		echo '<p><label><input type="checkbox" name="notify" value="1" checked> Skicka mejl till föreningen</label></p>';
		echo '<p><button class="button button-primary">Spara status</button></p></form></div>';

		if ( current_user_can( 'manage_options' ) ) {
			echo '<div class="card"><h2>Radera</h2><p>Raderar ansökan, historik och bilagor permanent. Går inte att ångra.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Radera ansökan permanent?\');">';
			self::form_fields( 'pus_admin_delete' );
			echo '<input type="hidden" name="application_id" value="' . (int) $app->id . '"><button class="button button-link-delete">Radera permanent</button></form></div>';
		}
		echo '</div></div></div>';
	}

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
	 * Associations list or detail.
	 */
	public static function page_associations() {
		self::check_cap();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( isset( $_GET['association'] ) ) {
			self::page_association_detail( absint( $_GET['association'] ) );
			return;
		}
		$prefill = array(
			'name'  => '',
			'email' => '',
			'phone' => '',
			'assoc' => '',
		);
		if ( isset( $_GET['from_request'] ) ) {
			foreach ( PUS_Data::get_join_requests() as $req ) {
				if ( (int) $req->id === absint( $_GET['from_request'] ) ) {
					$prefill = array(
						'name'  => $req->name,
						'email' => $req->email,
						'phone' => $req->phone,
						'assoc' => $req->congregation,
					);
				}
			}
		}
		// phpcs:enable
		$base = admin_url( 'admin.php?page=pus-associations' );
		echo '<div class="wrap pus-admin"><h1>Föreningar</h1>';
		self::notice();
		echo '<div class="pus-admin-grid"><div><table class="widefat striped"><thead><tr><th>Förening</th><th>Bankgiro/postgiro</th><th>Medlemmar</th><th>Admins</th></tr></thead><tbody>';
		$list = PUS_Data::get_associations();
		if ( ! $list ) {
			echo '<tr><td colspan="4">Inga föreningar ännu.</td></tr>';
		}
		foreach ( $list as $a ) {
			printf(
				'<tr><td><a href="%s"><strong>%s</strong></a></td><td>%s</td><td>%d</td><td>%d</td></tr>',
				esc_url( add_query_arg( 'association', $a->id, $base ) ),
				esc_html( $a->name ),
				esc_html( $a->bank_account ),
				count( PUS_Data::get_members( $a->id ) ),
				(int) PUS_Data::count_admins( $a->id )
			);
		}
		echo '</tbody></table></div><div><div class="card"><h2>Ny förening</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		self::form_fields( 'pus_admin_assoc_create' );
		printf(
			'<p><label>Föreningens namn<br><input name="name" class="regular-text" required value="%1$s"></label></p>
			<p><label>Bankgiro/postgiro<br><input name="bank_account" class="regular-text"></label></p>
			<h3>Första admin</h3>
			<p><label>Namn<br><input name="admin_name" class="regular-text" required value="%2$s"></label></p>
			<p><label>Mejl<br><input type="email" name="admin_email" class="regular-text" required value="%3$s"></label></p>
			<p><label>Telefon<br><input name="admin_phone" class="regular-text" value="%4$s"></label></p>
			<p><label><input type="checkbox" name="notify" value="1" checked> Skicka välkomstmejl</label></p>
			<p><button class="button button-primary">Skapa förening</button></p>',
			esc_attr( $prefill['assoc'] ),
			esc_attr( $prefill['name'] ),
			esc_attr( $prefill['email'] ),
			esc_attr( $prefill['phone'] )
		);
		echo '</form></div></div></div></div>';
	}

	/**
	 * One association: edit and members.
	 *
	 * @param int $id Association ID.
	 */
	private static function page_association_detail( $id ) {
		$a = PUS_Data::get_association( $id );
		echo '<div class="wrap pus-admin"><p><a href="' . esc_url( admin_url( 'admin.php?page=pus-associations' ) ) . '">‹ Alla föreningar</a></p>';
		if ( ! $a ) {
			echo '<h1>Föreningen hittades inte</h1></div>';
			return;
		}
		echo '<h1>' . esc_html( $a->name ) . '</h1>';
		self::notice();
		echo '<div class="pus-admin-grid"><div><table class="widefat striped"><thead><tr><th>Namn</th><th>Mejl</th><th>Telefon</th><th>Roll</th><th>Behörighet</th><th></th></tr></thead><tbody>';
		$members = PUS_Data::get_members( $a->id );
		if ( ! $members ) {
			echo '<tr><td colspan="6">Inga medlemmar.</td></tr>';
		}
		foreach ( $members as $m ) {
			$is_admin = PUS_Data::is_assoc_admin( $m->ID );
			printf(
				'<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>',
				esc_html( $m->display_name ),
				esc_html( $m->user_email ),
				esc_html( get_user_meta( $m->ID, 'pus_phone', true ) ),
				esc_html( get_user_meta( $m->ID, 'pus_role_title', true ) ),
				$is_admin ? 'Admin' : 'Medlem'
			);
			foreach ( array( ( $is_admin ? 'remove_admin' : 'make_admin' ) => ( $is_admin ? 'Ta bort admin' : 'Gör till admin' ), 'remove' => 'Ta bort' ) as $do => $label ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
				self::form_fields( 'pus_admin_member_action' );
				printf( '<input type="hidden" name="user_id" value="%d"><input type="hidden" name="association_id" value="%d"><input type="hidden" name="do" value="%s"><button class="button-link%s">%s</button></form> ', (int) $m->ID, (int) $a->id, esc_attr( $do ), 'remove' === $do ? ' button-link-delete' : '', esc_html( $label ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<div class="card"><h2>Lägg till medlem</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		self::form_fields( 'pus_admin_member_add' );
		printf( '<input type="hidden" name="association_id" value="%d">', (int) $a->id );
		echo '<p><label>Namn<br><input name="name" class="regular-text" required></label></p><p><label>Mejl<br><input type="email" name="email" class="regular-text" required></label></p><p><label>Telefon<br><input name="phone" class="regular-text"></label></p><p><label><input type="checkbox" name="is_admin" value="1"> Förenings-admin</label></p><p><label><input type="checkbox" name="notify" value="1" checked> Skicka välkomstmejl</label></p><p><button class="button button-primary">Lägg till</button></p></form></div></div>';

		echo '<div><div class="card"><h2>Uppgifter</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		self::form_fields( 'pus_admin_assoc_save' );
		printf( '<input type="hidden" name="association_id" value="%d"><p><label>Namn<br><input name="name" class="regular-text" required value="%s"></label></p><p><label>Bankgiro/postgiro<br><input name="bank_account" class="regular-text" value="%s"></label></p><p><button class="button button-primary">Spara</button></p>', (int) $a->id, esc_attr( $a->name ), esc_attr( $a->bank_account ) );
		echo '</form></div></div></div></div>';
	}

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
	 * Requests list.
	 */
	public static function page_requests() {
		self::check_cap();
		echo '<div class="wrap pus-admin"><h1>Förfrågningar från nya föreningar</h1>';
		self::notice();
		echo '<table class="widefat striped"><thead><tr><th>Datum</th><th>Namn</th><th>Mejl</th><th>Telefon</th><th>Församling</th><th>Meddelande</th><th>Status</th><th></th></tr></thead><tbody>';
		$list = PUS_Data::get_join_requests();
		if ( ! $list ) {
			echo '<tr><td colspan="8">Inga förfrågningar.</td></tr>';
		}
		foreach ( $list as $r ) {
			printf(
				'<tr><td>%s</td><td>%s</td><td><a href="mailto:%s">%s</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>',
				esc_html( PUS_Data::format_date( $r->created_at ) ),
				esc_html( $r->name ),
				esc_attr( $r->email ),
				esc_html( $r->email ),
				esc_html( $r->phone ),
				esc_html( $r->congregation ),
				nl2br( esc_html( (string) $r->message ) ),
				$r->handled ? 'Hanterad' : '<strong>Ny</strong>'
			);
			if ( ! $r->handled ) {
				echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=pus-associations&from_request=' . (int) $r->id ) ) . '">Skapa förening</a> ';
			}
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
			self::form_fields( 'pus_admin_request_toggle' );
			printf( '<input type="hidden" name="request_id" value="%d"><button class="button-link">%s</button></form></td></tr>', (int) $r->id, $r->handled ? 'Markera som ny' : 'Markera hanterad' );
		}
		echo '</tbody></table></div>';
	}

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
