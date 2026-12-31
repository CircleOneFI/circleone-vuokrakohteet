<?php
/**
 * WP-CLI: wp vuokrakohteet
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Vuokrakohteiden synkkaus Kivestä.
 */
final class Covk_Cli {

	/**
	 * Ajaa synkkauksen.
	 *
	 * ## EXAMPLES
	 *
	 *     wp vuokrakohteet sync
	 */
	public function sync(): void {
		$status = Covk_Sync::run( HOUR_IN_SECONDS );
		if ( 'busy' === $status['result'] ) {
			WP_CLI::log( __( 'Toinen ajo on kesken.', 'circleone-vuokrakohteet' ) );
			return;
		}
		$this->status();
	}

	/**
	 * Kertoo viimeisimmän ajon tuloksen ja kohteet, joilta puuttuu kuvia. Vain lukee.
	 *
	 * ## EXAMPLES
	 *
	 *     wp vuokrakohteet status
	 */
	public function status(): void {
		$status = Covk_Sync::status();
		if ( ! $status ) {
			WP_CLI::log( __( 'Synkkausta ei ole vielä ajettu.', 'circleone-vuokrakohteet' ) );
			return;
		}
		$problem = Covk_Admin::problem( $status );
		WP_CLI::log( wp_date( 'j.n.Y H.i', $status['time'] ) . ': ' . ( '' === $problem ? __( 'onnistui', 'circleone-vuokrakohteet' ) : $problem ) );
		$listings = Covk_Sync::listings();
		/* translators: %d: number of listings */
		WP_CLI::log( sprintf( __( 'Kohteita sivustolla: %d', 'circleone-vuokrakohteet' ), count( $listings ) ) );
		foreach ( $listings as $number => $id ) {
			$counts = Covk_Images::counts( $id );
			if ( $counts['saved'] < $counts['wanted'] ) {
				/* translators: 1: number of the listing, 2: pictures on the site, 3: pictures in Kivi */
				WP_CLI::log( sprintf( __( 'Kohde %1$d: kuvia %2$d/%3$d', 'circleone-vuokrakohteet' ), $number, $counts['saved'], $counts['wanted'] ) );
			}
		}
	}
}
