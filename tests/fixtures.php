<?php
/** A made-up Kivi. */

declare(strict_types=1);

const KIVI = 'https://kivi.etuovi.com/ext-api/v1/realties/homepage?FIELD_SET=extensive';

function picture_url( string $name ): string {
	return 'https://kuvat.example.test/' . $name;
}

/** Puts a picture on the server Kivi's addresses point to, and gives its entry. */
function picture( string $name, int $seq, string $type = 'OTHER', int $is_public = 1 ): array {
	$GLOBALS['covk_test_http'][ picture_url( $name ) ] = array(
		'code' => 200,
		'body' => base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ), // 1 x 1 PNG
	);
	return array(
		'IMAGE_URL'            => picture_url( $name ),
		'IMAGE_IV_SELECT_FLAG' => $is_public,
		'SEQ'                  => $seq,
		'TYPE'                 => $type,
	);
}

/** A listing as Kivi gives it. */
function listing( int $number, array $pictures = array(), array $more = array() ): array {
	return array_replace(
		array(
			'REALTY_UNIQUE_NO' => $number,
			'_indexedAt'       => '2026-12-01T10:00:00',
			'REALTYTYPE'       => 'kerrostalo',
			'TOTAL_AREA_M2'    => 54.5,
			'TOWN'             => 'Mallila',
			'QUARTEROFTOWN'    => 'Keskusta',
			'PRESENTATION'     => 'Valoisa <strong>kaksio</strong>.',
			'OTHERSPACES'      => array( 'kellari', 'sauna' ),
			'ASSIGNMENT'       => array(
				'RENT'             => 650,
				'PETSALLOWED_FLAG' => 0,
			),
			'REALTYOPTIONS'    => array( 'STOVE' => array( 'induktioliesi' ) ),
			'IMAGES'           => $pictures,
		),
		$more
	);
}

function kivi_answers( mixed $body, int $code = 200 ): void {
	$GLOBALS['covk_test_http'][ KIVI ] = array(
		'code' => $code,
		'body' => is_string( $body ) ? $body : (string) json_encode( $body ),
	);
}

/** How many times each address was asked since the last call. */
function requests( string $part = '' ): int {
	$count                    = count( array_filter( $GLOBALS['covk_requests'], static fn( array $request ): bool => str_contains( $request[0], $part ) ) );
	$GLOBALS['covk_requests'] = array();
	return $count;
}

/** Addresses of the pictures a visitor sees, in order, by name. */
function shown( int $number ): array {
	return array_map( static fn( int $id ): string => basename( (string) get_post_meta( $id, '_covk_source' ) ), get_field( 'vuokrakohde_kuvagalleria', site_listing( $number ) ) );
}

/** Id of the listing on the site, 0 when it is not there. */
function site_listing( int $number ): int {
	return Covk_Sync::listings()[ $number ] ?? 0;
}

/** A listing and pictures as the theme's old sync left them. */
function old_listing( int $number, int $pictures, string $indexed_at = '2026-12-01T10:00:00' ): int {
	$id = wp_insert_post(
		array(
			'post_type'   => 'vuokrakohde',
			'post_status' => 'publish',
			'post_title'  => 'Vanha',
			'meta_input'  => array(
				'realty_unique_no' => $number,
				'indexedat'        => $indexed_at,
			),
		)
	);
	for ( $i = 1; $i <= $pictures; $i++ ) {
		old_picture( "kivikohde_{$number}_$i.jpg", $id );
	}
	return $id;
}

function old_picture( string $file, int $listing = 0 ): int {
	file_put_contents( $GLOBALS['covk_test_dir'] . '/' . $file, 'vanha' );
	return wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_status'    => 'inherit',
		),
		$file,
		$listing
	);
}
