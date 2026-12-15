<?php
/**
 * Board view in the portal: overview, applications with decisions, associations and
 * join requests. Replaces the old wp-admin lists; settings and application types stay
 * in wp-admin. Status, association and member changes reuse the PUS_Admin handlers.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Board.
 */
class PUS_Board {

	/**
	 * Views, selected with ?vy=.
	 *
	 * @var string[]
	 */
	const VIEWS = array( 'oversikt', 'ansokningar', 'ansokan', 'foreningar', 'forening', 'forfragningar' );

	/**
	 * Cached counts for navigation badges.
	 *
	 * @var array|null
	 */
	private static $counts = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'pus_board', array( __CLASS__, 'sc_board' ) );
		add_action( 'admin_post_pus_board_note', array( __CLASS__, 'handle_note' ) );
		add_action( 'admin_post_pus_board_export', array( __CLASS__, 'handle_export' ) );
	}

	/* ------------------------------------------------------------------
	 * URLs and state
	 * ------------------------------------------------------------------ */

	/**
	 * URL to a board view.
	 *
	 * @param string $view View key.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $view = 'oversikt', array $args = array() ) {
		if ( 'oversikt' !== $view ) {
			$args = array_merge( array( 'vy' => $view ), $args );
		}
		return PUS_Portal::page_url( 'board', $args );
	}

	/**
	 * Current view key.
	 *
	 * @return string
	 */
	public static function view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$view = isset( $_GET['vy'] ) ? sanitize_key( wp_unslash( $_GET['vy'] ) ) : '';
		return in_array( $view, self::VIEWS, true ) ? $view : 'oversikt';
	}

	/**
	 * Navigation item for the current view (detail views highlight their list).
	 *
	 * @return string
	 */
	public static function nav_key() {
		$map = array(
			'ansokan'  => 'ansokningar',
			'forening' => 'foreningar',
		);
		$view = self::view();
		return isset( $map[ $view ] ) ? $map[ $view ] : $view;
	}

	/**
	 * Board navigation: key => [label, icon, badge count].
	 *
	 * @return array<string, array{0:string, 1:string, 2:int}>
	 */
	public static function nav() {
		$counts = self::counts();
		return array(
			'oversikt'      => array( 'Översikt', 'home', 0 ),
			'ansokningar'   => array( 'Ansökningar', 'inbox', $counts['review'] ),
			'foreningar'    => array( 'Föreningar', 'users', 0 ),
			'forfragningar' => array( 'Förfrågningar', 'mail', $counts['requests'] ),
		);
	}

	/**
	 * Status group used by the board's list tabs.
	 *
	 * @param string $status Status key.
	 * @return string review|supplement|approved|paid|rejected
	 */
	public static function group( $status ) {
		return PUS_Statuses::SUBMITTED === $status ? 'review' : $status;
	}

	/**
	 * Tabs for the applications list: group => label.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		return array(
			'review'     => 'Att granska',
			'supplement' => 'Komplettering',
			'approved'   => 'Att betala ut',
			'paid'       => 'Betalda',
			'rejected'   => 'Avslag',
			'all'        => 'Alla',
		);
	}

	/**
	 * Counts and sums across all applications.
	 *
	 * @return array{review:int, supplement:int, approved:int, approved_sum:int, paid_year:int, paid_count:int, requests:int}
	 */
	public static function counts() {
		if ( null !== self::$counts ) {
			return self::$counts;
		}
		$counts = array(
			'review'       => 0,
			'supplement'   => 0,
			'approved'     => 0,
			'approved_sum' => 0,
			'paid_year'    => 0,
			'paid_count'   => 0,
			'requests'     => 0,
		);
		$year   = gmdate( 'Y' );
		foreach ( PUS_Data::get_all_applications() as $app ) {
			$group = self::group( $app->status );
			if ( 'review' === $group || 'supplement' === $group ) {
				++$counts[ $group ];
			} elseif ( 'approved' === $group ) {
				++$counts['approved'];
				$counts['approved_sum'] += (int) $app->amount;
			} elseif ( 'paid' === $group && 0 === strpos( (string) $app->updated_at, $year ) ) {
				++$counts['paid_count'];
				$counts['paid_year'] += (int) $app->amount;
			}
		}
		foreach ( PUS_Data::get_join_requests() as $request ) {
			if ( ! $request->handled ) {
				++$counts['requests'];
			}
		}
		self::$counts = $counts;
		return $counts;
	}

	/**
	 * Days since a UTC datetime, as text ("i dag", "1 dag", "5 dagar").
	 *
	 * @param string $utc MySQL datetime (UTC).
	 * @return string
	 */
	public static function days_since( $utc ) {
		$days = (int) floor( ( time() - strtotime( $utc . ' UTC' ) ) / DAY_IN_SECONDS );
		if ( $days < 1 ) {
			return 'i dag';
		}
		return 1 === $days ? '1 dag' : $days . ' dagar';
	}

	/**
	 * Association names by ID.
	 *
	 * @return array<int,string>
	 */
	public static function association_names() {
		$names = array();
		foreach ( PUS_Data::get_associations() as $a ) {
			$names[ (int) $a->id ] = $a->name;
		}
		return $names;
	}

	/* ------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	/**
	 * [pus_board]
	 *
	 * @return string
	 */
	public static function sc_board() {
		$ctx = PUS_Portal::context();
		if ( ! $ctx ) {
			return PUS_Portal::shell( 'login', '<div class="pus-card pus-card--pad"><p>Du behöver <a href="' . esc_url( PUS_Portal::page_url( 'login' ) ) . '">logga in</a>.</p></div>' );
		}
		if ( ! current_user_can( 'pus_manage' ) ) {
			return PUS_Portal::shell( 'board', '<div class="pus-empty">' . PUS_Icons::get( 'shield', 'pus-empty__icon' ) . '<h2>Bara för styrelsen</h2><p>Den här sidan är till för Pingst Ung Stockholms styrelse.</p></div>' );
		}

		$view = self::view();
		switch ( $view ) {
			case 'ansokningar':
				$inner = self::view_applications();
				break;
			case 'ansokan':
				$inner = self::view_application( $ctx );
				break;
			case 'foreningar':
				$inner = self::view_associations();
				break;
			case 'forening':
				$inner = self::view_association();
				break;
			case 'forfragningar':
				$inner = PUS_Portal::render( 'board/requests', array( 'requests' => PUS_Data::get_join_requests() ) );
				break;
			default:
				$inner = self::view_overview( $ctx );
		}
		return PUS_Portal::shell( 'board', $inner );
	}

	/**
	 * Overview.
	 *
	 * @param array $ctx Context.
	 * @return string
	 */
	private static function view_overview( $ctx ) {
		$review  = array();
		$payouts = array();
		foreach ( PUS_Data::get_all_applications() as $app ) {
			$group = self::group( $app->status );
			if ( 'review' === $group ) {
				$review[] = $app;
			} elseif ( 'approved' === $group ) {
				$payouts[] = $app;
			}
		}
		// Oldest first: the one that has waited longest is on top.
		$oldest = static function ( $a, $b ) {
			return strcmp( $a->updated_at, $b->updated_at );
		};
		usort( $review, $oldest );
		usort( $payouts, $oldest );

		return PUS_Portal::render(
			'board/overview',
			array(
				'ctx'     => $ctx,
				'counts'  => self::counts(),
				'review'  => $review,
				'payouts' => $payouts,
				'recent'  => PUS_Data::get_recent_history( 8 ),
				'names'   => self::association_names(),
			)
		);
	}

	/**
	 * Applications list.
	 *
	 * @return string
	 */
	private static function view_applications() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$tab = isset( $_GET['flik'] ) ? sanitize_key( wp_unslash( $_GET['flik'] ) ) : 'review';
		$tab = array_key_exists( $tab, self::tabs() ) ? $tab : 'review';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$assoc = isset( $_GET['forening'] ) ? absint( $_GET['forening'] ) : 0;
		return PUS_Portal::render(
			'board/applications',
			array(
				'apps'  => PUS_Data::get_all_applications(),
				'tab'   => $tab,
				'assoc' => $assoc,
				'names' => self::association_names(),
				'types' => PUS_Types::get_active(),
			)
		);
	}

	/**
	 * Application detail with decision panel.
	 *
	 * @param array $ctx Context.
	 * @return string
	 */
	private static function view_application( $ctx ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$app = isset( $_GET['id'] ) ? PUS_Data::get_application( absint( $_GET['id'] ) ) : null;
		if ( ! $app ) {
			return self::not_found( 'Ansökan hittades inte', 'ansokningar', 'Till ansökningarna' );
		}
		$applicant = $app->user_id ? get_userdata( $app->user_id ) : null;
		return PUS_Portal::render(
			'board/application',
			array(
				'ctx'         => $ctx,
				'app'         => $app,
				'association' => PUS_Data::get_association( $app->association_id ),
				'applicant'   => $applicant ? $applicant : null,
				'history'     => PUS_Data::get_history( $app->id, true ),
				'attachments' => PUS_Data::get_attachments( $app->id ),
			)
		);
	}

	/**
	 * Associations list and create form.
	 *
	 * @return string
	 */
	private static function view_associations() {
		$rows = array();
		foreach ( PUS_Data::get_associations() as $a ) {
			$members = PUS_Data::get_members( $a->id );
			$admins  = array_filter(
				$members,
				static function ( $m ) {
					return PUS_Data::is_assoc_admin( $m->ID );
				}
			);
			$rows[]  = array(
				'association' => $a,
				'members'     => count( $members ),
				'admins'      => array_values( $admins ),
				'stats'       => PUS_Data::association_stats( $a->id ),
			);
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$request = isset( $_GET['fran'] ) ? PUS_Data::get_join_request( absint( $_GET['fran'] ) ) : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$open = $request || isset( $_GET['ny'] );
		return PUS_Portal::render(
			'board/associations',
			array(
				'rows'    => $rows,
				'request' => $request,
				'open'    => $open,
			)
		);
	}

	/**
	 * Association detail: details, members, applications.
	 *
	 * @return string
	 */
	private static function view_association() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$a = isset( $_GET['id'] ) ? PUS_Data::get_association( absint( $_GET['id'] ) ) : null;
		if ( ! $a ) {
			return self::not_found( 'Föreningen hittades inte', 'foreningar', 'Till föreningarna' );
		}
		$apps = array_merge(
			PUS_Data::get_association_applications( $a->id, false ),
			PUS_Data::get_association_applications( $a->id, true )
		);
		return PUS_Portal::render(
			'board/association',
			array(
				'association' => $a,
				'members'     => PUS_Data::get_members( $a->id ),
				'apps'        => $apps,
				'stats'       => PUS_Data::association_stats( $a->id ),
				'max_admins'  => PUS_Data::max_admins(),
			)
		);
	}

	/**
	 * Empty state for a missing item.
	 *
	 * @param string $title Heading.
	 * @param string $back  View to link back to.
	 * @param string $label Link text.
	 * @return string
	 */
	private static function not_found( $title, $back, $label ) {
		return '<div class="pus-empty">' . PUS_Icons::get( 'search', 'pus-empty__icon' ) . '<h2>' . esc_html( $title ) . '</h2><p>Den kan ha raderats.</p><p><a class="pus-btn pus-btn--secondary" href="' . esc_url( self::url( $back ) ) . '">' . esc_html( $label ) . '</a></p></div>';
	}

	/* ------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Add an internal note (visible to the board only).
	 */
	public static function handle_note() {
		if ( ! current_user_can( 'pus_manage' ) ) {
			wp_die( 'Ingen behörighet.', 403 );
		}
		check_admin_referer( 'pus_board_note' );
		$id   = absint( isset( $_POST['application_id'] ) ? $_POST['application_id'] : 0 );
		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( ! PUS_Data::get_application( $id ) ) {
			PUS_Portal::flash( 'error', 'Ansökan hittades inte.' );
			wp_safe_redirect( self::url( 'ansokningar' ) );
			exit;
		}
		if ( '' === $note ) {
			PUS_Portal::flash( 'error', 'Skriv en anteckning först.' );
		} else {
			PUS_Data::add_history( $id, get_current_user_id(), 'note', '', $note );
			PUS_Portal::flash( 'success', 'Anteckningen är sparad. Den syns bara för styrelsen.' );
		}
		wp_safe_redirect( self::url( 'ansokan', array( 'id' => $id ) ) . '#historik' );
		exit;
	}

	/**
	 * Download all applications as CSV (opens in Excel).
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'pus_manage' ) ) {
			wp_die( 'Ingen behörighet.', 403 );
		}
		check_admin_referer( 'pus_board_export' );
		$names = self::association_names();
		$rows  = array( array( 'ID', 'Titel', 'Förening', 'Typ', 'Sökande', 'Sökt belopp (kr)', 'Status', 'Arkiverad', 'Inskickad', 'Uppdaterad' ) );
		foreach ( PUS_Data::get_all_applications() as $app ) {
			$rows[] = array(
				(int) $app->id,
				$app->title,
				isset( $names[ (int) $app->association_id ] ) ? $names[ (int) $app->association_id ] : '',
				PUS_Types::name( $app->type_id ),
				$app->applicant_name,
				(int) $app->amount,
				PUS_Statuses::label( $app->status ),
				$app->archived ? 'Ja' : 'Nej',
				PUS_Data::format_date( $app->created_at ),
				PUS_Data::format_date( $app->updated_at ),
			);
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ansokningar-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- BOM so Excel reads UTF-8.
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $row ), ';', '"', '\\' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Neutralise spreadsheet formulas in text cells.
	 *
	 * @param mixed $value Cell value.
	 * @return mixed
	 */
	public static function csv_cell( $value ) {
		if ( is_string( $value ) && '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}
}
