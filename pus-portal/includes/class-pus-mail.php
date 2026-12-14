<?php
/**
 * Neutral notification e-mails. Sent with wp_mail(); use an SMTP plugin for delivery.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mail.
 */
class PUS_Mail {

	/**
	 * Plugin settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'board_emails'  => get_option( 'admin_email' ),
			'from_name'     => 'Pingst Ung Stockholm',
			'from_email'    => '',
			'copy_admins'   => 1,
			'national_link' => '',
			'display_mode'  => 'app',
			'main_site_url' => 'https://www.pingstungsthlm.nu/',
		);
		$saved    = get_option( 'pus_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	/**
	 * Board recipients.
	 *
	 * @return string[]
	 */
	public static function board_recipients() {
		$list = array_map( 'trim', explode( ',', (string) self::settings()['board_emails'] ) );
		return array_values( array_filter( $list, 'is_email' ) );
	}

	/**
	 * Send a plain-text mail with the portal signature.
	 *
	 * @param string|string[] $to      Recipient(s).
	 * @param string          $subject Subject.
	 * @param string          $body    Body.
	 * @return bool
	 */
	public static function send( $to, $subject, $body ) {
		if ( empty( $to ) ) {
			return false;
		}
		$settings = self::settings();
		$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( is_email( $settings['from_email'] ) ) {
			$headers[] = sprintf( 'From: %s <%s>', $settings['from_name'], $settings['from_email'] );
		}
		$body .= "\n\n-- \nPingst Ung Stockholm\n" . home_url( '/' );
		return wp_mail( $to, $subject, $body, $headers );
	}

	/**
	 * Login code.
	 *
	 * @param string $email E-mail.
	 * @param string $code  Six-digit code.
	 */
	public static function login_code( $email, $code ) {
		self::send(
			$email,
			'Din inloggningskod: ' . $code,
			"Hej!\n\nDin kod för att logga in i Pingst Ung Stockholms ansökningsportal är:\n\n    {$code}\n\nKoden gäller i 10 minuter och kan bara användas en gång. Har du inte försökt logga in kan du bortse från det här mejlet."
		);
	}

	/**
	 * Recipients for an application: applicant, plus association admins if enabled.
	 *
	 * @param object $application Application row.
	 * @return string[]
	 */
	private static function application_recipients( $application ) {
		$to        = array();
		$applicant = get_userdata( $application->user_id );
		if ( $applicant && PUS_Data::user_association_id( $applicant->ID ) === (int) $application->association_id ) {
			$to[] = $applicant->user_email;
		}
		if ( self::settings()['copy_admins'] ) {
			foreach ( PUS_Data::get_members( $application->association_id ) as $member ) {
				if ( PUS_Data::is_assoc_admin( $member->ID ) ) {
					$to[] = $member->user_email;
				}
			}
		}
		return array_values( array_unique( $to ) );
	}

	/**
	 * Applicant-side notice that something happened. No details in the mail.
	 *
	 * @param object $application Application row.
	 * @param string $status      Status key.
	 */
	public static function status_changed( $application, $status ) {
		$phrase = PUS_Statuses::mail_phrase( $status );
		self::send(
			self::application_recipients( $application ),
			'Din ansökan ' . $phrase,
			"Hej!\n\nEn ansökan från er förening {$phrase}.\n\nLogga in i portalen för att se mer:\n" . PUS_Portal::application_url( $application->id )
		);
	}

	/**
	 * Board notice: new application or supplement.
	 *
	 * @param object $application Application row.
	 * @param string $what        new|supplement.
	 */
	public static function board_notice( $application, $what ) {
		$subject = 'supplement' === $what ? 'Komplettering inkommen i portalen' : 'Ny ansökan i portalen';
		self::send(
			self::board_recipients(),
			$subject,
			"Hej!\n\n{$subject}.\n\nSe ärendet här:\n" . admin_url( 'admin.php?page=pus-portal&application=' . (int) $application->id )
		);
	}

	/**
	 * Board notice: new association request.
	 */
	public static function join_request() {
		self::send(
			self::board_recipients(),
			'Ny förfrågan från förening',
			"Hej!\n\nEn ny förening har skickat en förfrågan om att få använda ansökningsportalen.\n\nSe förfrågan här:\n" . admin_url( 'admin.php?page=pus-requests' )
		);
	}

	/**
	 * Welcome mail to a new member.
	 *
	 * @param int $user_id User ID.
	 */
	public static function new_member( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		self::send(
			$user->user_email,
			'Du har lagts till i ansökningsportalen',
			"Hej!\n\nDu har lagts till i Pingst Ung Stockholms ansökningsportal. Du loggar in med din mejladress och en kod som skickas till dig, inget lösenord behövs.\n\nLogga in här:\n" . PUS_Portal::page_url( 'login' )
		);
	}

	/**
	 * Warning when bank account changes: association admins and the board.
	 *
	 * @param int $association_id Association ID.
	 */
	public static function bank_changed( $association_id ) {
		$to = self::board_recipients();
		foreach ( PUS_Data::get_members( $association_id ) as $member ) {
			if ( PUS_Data::is_assoc_admin( $member->ID ) ) {
				$to[] = $member->user_email;
			}
		}
		self::send(
			array_values( array_unique( $to ) ),
			'Bankgiro/postgiro har ändrats',
			"Hej!\n\nBankgiro/postgiro för en förening i ansökningsportalen har just ändrats. Om ändringen inte var avsiktlig, kontakta Pingst Ung Stockholms styrelse direkt.\n\nLogga in för att se mer:\n" . PUS_Portal::page_url( 'association' )
		);
	}
}
