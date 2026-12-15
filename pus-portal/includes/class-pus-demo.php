<?php
/**
 * Demo data for local testing. Only available on local/development environments.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Demo data.
 */
class PUS_Demo {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_pus_demo_seed', array( __CLASS__, 'handle_seed' ) );
	}

	/**
	 * Demo accounts shown on the login page in test mode (only after seeding).
	 *
	 * @return array<int, array{email:string, name:string, role:string}>
	 */
	public static function accounts() {
		if ( ! get_option( 'pus_demo_seeded' ) ) {
			return array();
		}
		return array(
			array(
				'email' => 'anna@demo.test',
				'name'  => 'Anna Andersson',
				'role'  => 'Förenings-admin',
			),
			array(
				'email' => 'bertil@demo.test',
				'name'  => 'Bertil Berg',
				'role'  => 'Medlem',
			),
			array(
				'email' => 'sara@demo.test',
				'name'  => 'Sara Styrelse',
				'role'  => 'Styrelsen',
			),
		);
	}

	/**
	 * Admin button handler.
	 */
	public static function handle_seed() {
		if ( ! current_user_can( 'pus_manage' ) || ! PUS_Auth::dev_mode() ) {
			wp_die( 'Demodata kan bara skapas i en lokal testmiljö.', 403 );
		}
		check_admin_referer( 'pus_demo_seed' );
		self::seed();
		wp_safe_redirect( admin_url( 'admin.php?page=pus-settings&pus_demo=1' ) );
		exit;
	}

	/**
	 * Create demo associations, members and applications in every status. Runs once.
	 *
	 * @return bool False if already seeded or not a test environment.
	 */
	public static function seed() {
		if ( get_option( 'pus_demo_seeded' ) || ! PUS_Auth::dev_mode() ) {
			return false;
		}
		PUS_Install::create_tables();
		PUS_Install::create_roles();

		$a = PUS_Data::create_association( 'Pingstkyrkan Demostad Ung', '123-4567' );
		$b = PUS_Data::create_association( 'Filadelfia Ung', '987-6543' );

		$anna   = PUS_Data::add_member( $a, 'Anna Andersson', 'anna@demo.test', '070-111 22 33', true );
		$bertil = PUS_Data::add_member( $a, 'Bertil Berg', 'bertil@demo.test', '070-444 55 66', false );
		PUS_Data::add_member( $a, 'Cecilia Carlsson', 'cecilia@demo.test', '', false );
		$david = PUS_Data::add_member( $b, 'David Dahl', 'david@demo.test', '', true );
		if ( is_wp_error( $anna ) || is_wp_error( $bertil ) ) {
			return false;
		}
		update_user_meta( $anna, 'pus_role_title', 'Ungdomsledare' );
		update_user_meta( $bertil, 'pus_role_title', 'Kassör' );

		$board = get_user_by( 'email', 'sara@demo.test' );
		$board = $board ? $board->ID : wp_insert_user(
			array(
				'user_login'   => 'sara-styrelse',
				'user_email'   => 'sara@demo.test',
				'user_pass'    => wp_generate_password( 32 ),
				'display_name' => 'Sara Styrelse',
				'role'         => 'pus_board',
			)
		);
		$board = is_wp_error( $board ) ? 0 : (int) $board;

		$types = array();
		foreach ( PUS_Types::get_active() as $type ) {
			$types[ PUS_Icons::for_type( $type->ID ) ] = $type->ID;
		}
		$type = static function ( $icon ) use ( $types ) {
			return isset( $types[ $icon ] ) ? $types[ $icon ] : (int) reset( $types );
		};

		$items = array(
			array( 'Sommarläger på Kårsö', 'tent', $anna, 14000, 48500, PUS_Statuses::SUPPLEMENT, 'Bifoga en budget som visar kostnad per deltagare.' ),
			array( 'Ledarhelg hösten 2027', 'graduation', $bertil, 5000, 9200, PUS_Statuses::REVIEW, '' ),
			array( 'Fotbollskvällar i parken', 'megaphone', $anna, 7500, 11000, PUS_Statuses::APPROVED, 'Beviljat enligt riktlinjerna. Lycka till!' ),
			array( 'Konfaläger våren', 'tent', $bertil, 10000, 26000, PUS_Statuses::PAID, '' ),
			array( 'Kör-projekt med skolan', 'calendar', $anna, 15000, 60000, PUS_Statuses::REJECTED, 'Projektet riktar sig främst till vuxna och ligger utanför riktlinjerna.' ),
		);
		if ( ! is_wp_error( $david ) ) {
			$items[] = array( 'Tjejhelg med övernattning', 'tent', $david, 8000, 15500, PUS_Statuses::REVIEW, '', $b );
			$items[] = array( 'Ledarutbildning i Bibelskolan', 'graduation', $david, 4500, 6000, PUS_Statuses::APPROVED, '', $b );
		}
		foreach ( $items as $i ) {
			$id = PUS_Data::create_application(
				array(
					'association_id' => isset( $i[7] ) ? $i[7] : $a,
					'type_id'        => $type( $i[1] ),
					'user_id'        => $i[2],
					'title'          => $i[0],
					'amount'         => $i[3],
					'data'           => array(
						'fields'   => array(
							array(
								'label' => 'Namn på ansökan',
								'value' => $i[0],
							),
							array(
								'label' => 'Beskrivning',
								'value' => 'Demoansökan skapad för att testa portalen.',
							),
							array(
								'label' => 'Total kostnad',
								'value' => PUS_Data::format_amount( $i[4] ),
							),
							array(
								'label' => 'Sökt belopp',
								'value' => PUS_Data::format_amount( $i[3] ),
							),
						),
						'snapshot' => array(
							array(
								'label' => 'Förening',
								'value' => isset( $i[7] ) ? 'Filadelfia Ung' : 'Pingstkyrkan Demostad Ung',
							),
							array(
								'label' => 'Bankgiro/postgiro',
								'value' => isset( $i[7] ) ? '987-6543' : '123-4567',
							),
						),
					),
				)
			);
			if ( PUS_Statuses::PAID === $i[5] ) {
				PUS_Data::set_status( $id, PUS_Statuses::APPROVED, '', $board );
			}
			if ( PUS_Statuses::REVIEW !== $i[5] ) {
				PUS_Data::set_status( $id, $i[5], $i[6], $board );
			}
			if ( 'Ledarhelg hösten 2027' === $i[0] ) {
				PUS_Data::add_history( $id, $board, 'note', '', 'Tas upp på styrelsemötet. Kolla om de fått bidrag för samma helg tidigare.' );
			}
		}

		PUS_Data::create_join_request(
			array(
				'name'         => 'Erik Ek',
				'email'        => 'erik@demo.test',
				'phone'        => '070-000 00 00',
				'congregation' => 'Pingstkyrkan Nyby',
				'message'      => 'Vi startar en ungdomsgrupp i höst och vill kunna söka bidrag.',
			)
		);
		PUS_Data::create_join_request(
			array(
				'name'         => 'Fatima Falk',
				'email'        => 'fatima@demo.test',
				'phone'        => '',
				'congregation' => 'Elimkyrkan Ung',
				'message'      => '',
			)
		);

		update_option( 'pus_demo_seeded', 1 );
		return true;
	}
}
