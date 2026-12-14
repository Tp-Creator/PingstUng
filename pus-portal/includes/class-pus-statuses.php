<?php
/**
 * Application statuses and their labels.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Status definitions. "Archived" is a flag on the application, not a status.
 */
class PUS_Statuses {

	const SUBMITTED  = 'submitted';
	const REVIEW     = 'review';
	const SUPPLEMENT = 'supplement';
	const APPROVED   = 'approved';
	const PAID       = 'paid';
	const REJECTED   = 'rejected';

	/**
	 * All statuses with label and explanation shown to applicants.
	 *
	 * @return array<string, array{label:string, text:string}>
	 */
	public static function all() {
		$statuses = array(
			self::SUBMITTED  => array(
				'label' => 'Skickad',
				'text'  => 'Ansökan har skickats in.',
			),
			self::REVIEW     => array(
				// Open question: the user may want this written as one word ("Väntarpåreview").
				'label' => 'Väntar på review',
				'text'  => 'Ansökan väntar på att styrelsen ska gå igenom den. Ansökningar tas upp löpande på styrelsemöten.',
			),
			self::SUPPLEMENT => array(
				'label' => 'Komplettering',
				'text'  => 'Styrelsen behöver mer information innan ansökan kan behandlas. Se vad som saknas nedan och skicka in en komplettering.',
			),
			self::APPROVED   => array(
				'label' => 'Godkänd',
				'text'  => 'Ansökan är godkänd. Bidraget betalas ut till föreningens bankgiro/postgiro.',
			),
			self::PAID       => array(
				'label' => 'Betald',
				'text'  => 'Bidraget är utbetalt. Du kan nu arkivera ansökan.',
			),
			self::REJECTED   => array(
				'label' => 'Avslag',
				'text'  => 'Ansökan har fått avslag. Se motiveringen nedan.',
			),
		);

		/**
		 * Filter status labels and texts.
		 *
		 * @param array $statuses Status definitions.
		 */
		return apply_filters( 'pus_statuses', $statuses );
	}

	/**
	 * Label for a status key.
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	public static function label( $status ) {
		$all = self::all();
		return isset( $all[ $status ] ) ? $all[ $status ]['label'] : $status;
	}

	/**
	 * Applicant-facing explanation for a status key.
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	public static function text( $status ) {
		$all = self::all();
		return isset( $all[ $status ] ) ? $all[ $status ]['text'] : '';
	}

	/**
	 * Whether a status key is valid.
	 *
	 * @param string $status Status key.
	 * @return bool
	 */
	public static function is_valid( $status ) {
		return array_key_exists( $status, self::all() );
	}

	/**
	 * Statuses from which the applicant may archive the application.
	 *
	 * @return string[]
	 */
	public static function archivable() {
		return array( self::PAID, self::REJECTED );
	}

	/**
	 * Statuses the board can set manually from the admin panel.
	 *
	 * @return string[]
	 */
	public static function board_settable() {
		return array( self::REVIEW, self::SUPPLEMENT, self::APPROVED, self::PAID, self::REJECTED );
	}

	/**
	 * Neutral phrase used in notification e-mails ("din ansökan är ...").
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	public static function mail_phrase( $status ) {
		$phrases = array(
			self::SUBMITTED  => 'har skickats in',
			self::REVIEW     => 'väntar på granskning',
			self::SUPPLEMENT => 'behöver kompletteras',
			self::APPROVED   => 'är godkänd',
			self::PAID       => 'är utbetald',
			self::REJECTED   => 'har fått ett beslut',
		);
		return isset( $phrases[ $status ] ) ? $phrases[ $status ] : 'har uppdaterats';
	}
}
