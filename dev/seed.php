<?php
/**
 * Runs the sync on a development site against a made-up Kivi. No request
 * leaves the computer.
 *
 *   wp eval-file dev/seed.php          four listings with pictures
 *   wp eval-file dev/seed.php muutos   one changed, one gone, one new
 *   wp eval-file dev/seed.php poista   removes them
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

( static function ( string $mode ): void {
	if ( Covk_Kivi::has_credentials() ) {
		WP_CLI::error( 'Sivustolla on Kivi-tunnukset: testidataa ei ajeta sen päälle.' );
	}
	define( 'CIRCLEONE_KIVI_USERNAME', 'testi' );
	define( 'CIRCLEONE_KIVI_PASSWORD', 'testi' );

	$listing = static fn( int $number, string $town, int $rent, int $pictures, int $version = 1 ): array => array(
		'REALTY_UNIQUE_NO' => $number,
		'_indexedAt'       => "2026-12-0{$version}T10:00:00",
		'REALTYTYPE'       => 'kerrostalo',
		'TOTAL_AREA_M2'    => 30 + $number % 50,
		'LIVING_AREA_M2'   => 30 + $number % 50,
		'TOWN'             => $town,
		'QUARTEROFTOWN'    => 'Keskusta',
		'STREET'           => 'Mallikatu ' . $number % 10,
		'POSTCODE'         => '00000',
		'FLAT_STRUCTURE'   => '2h + kk + "parveke"',
		'PRESENTATION'     => '<p>Keksitty testikohde.</p>',
		'ASSIGNMENT'       => array( 'RENT' => $rent ),
		'IMAGES'           => array_map(
			static fn( int $i ): array => array(
				'IMAGE_URL'            => "https://kuvat.example.test/$number/$i.jpg",
				'IMAGE_IV_SELECT_FLAG' => 1,
				'SEQ'                  => $i,
				'TYPE'                 => 1 === $i ? 'MAIN' : 'OTHER',
			),
			range( 1, $pictures )
		),
	);
	$kivi    = 'muutos' === $mode
		? array( $listing( 9900001, 'Mallila', 700, 4, 2 ), $listing( 9900002, 'Mallila', 550, 5 ), $listing( 9900003, 'Esimerkkilä', 800, 2 ), $listing( 9900005, 'Mallila', 900, 3 ) )
		: array( $listing( 9900001, 'Mallila', 650, 3 ), $listing( 9900002, 'Mallila', 550, 5 ), $listing( 9900003, 'Esimerkkilä', 800, 2 ), $listing( 9900004, 'Esimerkkilä', 480, 1 ) );

	if ( 'poista' === $mode ) {
		foreach ( Covk_Sync::listings() as $number => $id ) {
			if ( $number >= 9900000 && $number < 9900010 ) {
				wp_delete_post( $id, true );
			}
		}
		delete_option( Covk_Sync::STATUS );
		WP_CLI::success( 'Testikohteet ja niiden kuvat poistettiin.' );
		return;
	}

	foreach ( Covk_Sync::listings() as $number => $id ) {
		if ( $number < 9900000 || $number >= 9900010 ) {
			WP_CLI::error( 'Sivustolla on muita Kivi-kohteita: testidata poistaisi ne.' );
		}
	}

	add_filter(
		'pre_http_request',
		static function ( mixed $answer, array $args, string $url ) use ( $kivi ): array {
			if ( str_starts_with( $url, 'https://kivi.etuovi.com/' ) ) {
				$body = (string) wp_json_encode( $kivi );
			} else {
				$image = imagecreatetruecolor( 1600, 1067 );
				imagefill( $image, 0, 0, (int) imagecolorallocate( $image, crc32( $url ) % 200, crc32( strrev( $url ) ) % 200, 120 ) );
				imagestring( $image, 5, 40, 40, $url, (int) imagecolorallocate( $image, 255, 255, 255 ) );
				ob_start();
				imagejpeg( $image );
				$body = (string) ob_get_clean();
			}
			return array(
				'headers'  => array(),
				'body'     => $body,
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		},
		10,
		3
	);
	( new Covk_Cli() )->sync();
} )( $args[0] ?? '' );
