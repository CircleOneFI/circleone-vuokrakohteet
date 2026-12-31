<?php
/**
 * Asks Kivi for the listings.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Covk_Kivi {

	private const URL = 'https://kivi.etuovi.com/ext-api/v1/realties/homepage?FIELD_SET=extensive';

	public static function has_credentials(): bool {
		return '' !== self::constant( 'CIRCLEONE_KIVI_USERNAME' ) && '' !== self::constant( 'CIRCLEONE_KIVI_PASSWORD' );
	}

	/**
	 * The listings by their number in Kivi, or why there are none. Listings
	 * are removed from the site by what is missing here, so anything but a
	 * complete, non-empty list is a failure.
	 *
	 * @return array{result: string, listings: array<int, array>} Result is "ok",
	 *         "unreachable", "limit", "login", "error", "invalid" or "empty".
	 */
	public static function fetch(): array {
		$response = wp_remote_get(
			self::URL,
			array(
				'timeout'     => 60,
				'redirection' => 0, // the credentials go to this address only
				'headers'     => array(
					'Accept'        => 'application/json',
					'Authorization' => 'Basic ' . base64_encode( self::constant( 'CIRCLEONE_KIVI_USERNAME' ) . ':' . self::constant( 'CIRCLEONE_KIVI_PASSWORD' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP basic authentication
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::failure( 'unreachable' );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return self::failure(
				match ( $code ) {
					429      => 'limit',
					401, 403 => 'login',
					default  => 'error',
				}
			);
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || ! array_is_list( $data ) ) {
			return self::failure( 'invalid' );
		}
		if ( array() === $data ) {
			return self::failure( 'empty' );
		}
		$listings = array();
		foreach ( $data as $listing ) {
			$number = is_array( $listing ) && is_scalar( $listing['REALTY_UNIQUE_NO'] ?? null ) ? (int) $listing['REALTY_UNIQUE_NO'] : 0;
			if ( $number <= 0 ) {
				return self::failure( 'invalid' );
			}
			$listings[ $number ] = $listing;
		}
		return array(
			'result'   => 'ok',
			'listings' => $listings,
		);
	}

	private static function failure( string $result ): array {
		return array(
			'result'   => $result,
			'listings' => array(),
		);
	}

	private static function constant( string $name ): string {
		return defined( $name ) ? (string) constant( $name ) : '';
	}
}
