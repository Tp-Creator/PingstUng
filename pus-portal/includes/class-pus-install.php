<?php
/**
 * Activation: tables, roles, pages, default application types.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class PUS_Install {

	/**
	 * Runs on plugin activation.
	 */
	public static function activate() {
		self::create_tables();
		self::create_roles();
		PUS_Types::register_post_type();
		self::create_pages();
		self::seed_types();
		PUS_Files::ensure_private_dir();
		update_option( 'pus_db_version', PUS_DB_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * Re-run table creation when the schema version changes.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'pus_db_version' ) !== PUS_DB_VERSION ) {
			self::create_tables();
			self::create_roles();
			add_action( 'init', array( __CLASS__, 'create_pages' ) ); // Adds pages introduced by updates; existing pages are kept.
			update_option( 'pus_db_version', PUS_DB_VERSION );
		}
	}

	/**
	 * Table names.
	 *
	 * @param string $name Short table name.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'pus_' . $name;
	}

	/**
	 * Create or update custom tables.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$associations = self::table( 'associations' );
		$applications = self::table( 'applications' );
		$history      = self::table( 'history' );
		$attachments  = self::table( 'attachments' );
		$codes        = self::table( 'login_codes' );
		$requests     = self::table( 'join_requests' );

		dbDelta(
			"CREATE TABLE {$associations} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(200) NOT NULL,
  bank_account varchar(50) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$applications} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  association_id bigint(20) unsigned NOT NULL,
  type_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  applicant_name varchar(200) NOT NULL DEFAULT '',
  title varchar(255) NOT NULL DEFAULT '',
  amount int(11) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'submitted',
  status_message text NULL,
  archived tinyint(1) NOT NULL DEFAULT 0,
  data longtext NULL,
  source varchar(20) NOT NULL DEFAULT 'builtin',
  source_ref bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY association_id (association_id),
  KEY status (status)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$history} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  application_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  event varchar(30) NOT NULL,
  status varchar(20) NOT NULL DEFAULT '',
  message text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY application_id (application_id)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$attachments} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  application_id bigint(20) unsigned NOT NULL,
  history_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  original_name varchar(255) NOT NULL,
  stored_name varchar(255) NOT NULL,
  mime varchar(100) NOT NULL DEFAULT '',
  size bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY application_id (application_id)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$codes} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(190) NOT NULL,
  code_hash varchar(64) NOT NULL,
  attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
  used tinyint(1) NOT NULL DEFAULT 0,
  expires_at datetime NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY email (email)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$requests} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(200) NOT NULL,
  email varchar(190) NOT NULL,
  phone varchar(50) NOT NULL DEFAULT '',
  congregation varchar(200) NOT NULL DEFAULT '',
  message text NULL,
  handled tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id)
) {$charset};"
		);
	}

	/**
	 * Roles: member (association admin is a user flag) and board.
	 */
	public static function create_roles() {
		if ( ! get_role( 'pus_member' ) ) {
			add_role( 'pus_member', 'Portal: medlem', array( 'read' => true ) );
		}
		if ( ! get_role( 'pus_board' ) ) {
			add_role(
				'pus_board',
				'Portal: styrelse',
				array(
					'read'       => true,
					'pus_manage' => true,
				)
			);
		}
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( 'pus_manage' ) ) {
			$admin->add_cap( 'pus_manage' );
		}
	}

	/**
	 * Portal page definitions: key => [title, slug, shortcode].
	 *
	 * @return array
	 */
	public static function page_definitions() {
		return array(
			'dashboard'   => array( 'Portal', 'portal', '[pus_dashboard]' ),
			'login'       => array( 'Logga in', 'logga-in', '[pus_login]' ),
			'new'         => array( 'Ny ansökan', 'ny-ansokan', '[pus_new_application]' ),
			'application' => array( 'Ansökan', 'ansokan', '[pus_application]' ),
			'archive'     => array( 'Arkiv', 'arkiv', '[pus_archive]' ),
			'profile'     => array( 'Min profil', 'profil', '[pus_profile]' ),
			'association' => array( 'Föreningsinställningar', 'forening', '[pus_association]' ),
			'join'        => array( 'Ny förening', 'ny-forening', '[pus_join_request]' ),
			'board'       => array( 'Styrelsen', 'styrelsen', '[pus_board]' ),
		);
	}

	/**
	 * Create portal pages once. Existing pages are kept so edits in Divi survive re-activation.
	 */
	public static function create_pages() {
		$pages = get_option( 'pus_pages', array() );
		$pages = is_array( $pages ) ? $pages : array();

		foreach ( self::page_definitions() as $key => $def ) {
			if ( ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) && 'trash' !== get_post_status( $pages[ $key ] ) ) {
				continue;
			}
			$parent  = ( 'dashboard' === $key ) ? 0 : (int) ( isset( $pages['dashboard'] ) ? $pages['dashboard'] : 0 );
			$content = $def[2];
			if ( 'join' === $key ) {
				$content = "<p>Vill er förening kunna söka bidrag hos Pingst Ung Stockholm? Fyll i formuläret så hör styrelsen av sig.</p>\n"
					. "<p>För att söka bidrag behöver föreningen vara bidragsberättigad, det vill säga ha rapporterat sina barn- och ungdomsgrupper till Pingst ung senast 31 december.</p>\n"
					. $def[2];
			}
			$id = wp_insert_post(
				array(
					'post_title'     => $def[0],
					'post_name'      => $def[1],
					'post_content'   => $content,
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'post_parent'    => $parent,
					'comment_status' => 'closed',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$pages[ $key ] = (int) $id;
			}
		}
		update_option( 'pus_pages', $pages );
	}

	/**
	 * Seed the four application types shown on the start page today.
	 */
	public static function seed_types() {
		if ( get_option( 'pus_types_seeded' ) ) {
			return;
		}
		$types = array(
			array( 'Läger', 'Ett läger innebär att ni övernattar en eller flera nätter.', 50, 14000, '' ),
			array( 'Långsiktigt projekt', 'Projekt som pågår över längre tid. Ansök först med beskrivning och kostnadsberäkning; efter godkännande skickar ni redovisningen som komplettering.', 75, 15000, '' ),
			array( 'Ledarutbildning', 'Utbildning för barn- och ungdomsledare.', 75, 5000, 'per termin' ),
			array( 'Utåtriktad satsning', 'Satsningar som når nya barn och unga.', 75, 7500, '' ),
		);
		$order = 0;
		foreach ( $types as $t ) {
			$id = wp_insert_post(
				array(
					'post_title'   => $t[0],
					'post_content' => $t[1],
					'post_status'  => 'publish',
					'post_type'    => PUS_Types::POST_TYPE,
					'menu_order'   => $order++,
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_pus_percent', $t[2] );
				update_post_meta( $id, '_pus_cap', $t[3] );
				update_post_meta( $id, '_pus_cap_note', $t[4] );
			}
		}
		update_option( 'pus_types_seeded', 1 );
	}
}
