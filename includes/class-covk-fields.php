<?php
/**
 * The ACF fields of a listing and what Kivi's answer puts in them.
 *
 * Sites already hold data under these keys and names, and themes print the
 * values as they are: neither may change.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Covk_Fields {

	public const GROUP = 'group_5adf3e46c3045';

	/** Name => [field key, path in Kivi's answer, unit after the value]. */
	private const TEXTS = array(
		'town'                   => array( 'field_5adf40f0b04b4', 'TOWN', '' ),
		'quarteroftown'          => array( 'field_5adf4116b04b7', 'QUARTEROFTOWN', '' ),
		'street'                 => array( 'field_5adf3f1f9132c', 'STREET', '' ),
		'postcode'               => array( 'field_5adf3f159132b', 'POSTCODE', '' ),
		'stairway'               => array( 'field_5adf406e109ae', 'STAIRWAY', '' ),
		'door_number'            => array( 'field_5adf41d1b04c2', 'DOOR_NUMBER', '' ),
		'floor'                  => array( 'field_5adf3ec75d0f9', 'FLOOR', '' ),
		'floors'                 => array( 'field_5adf3ef75d0fb', 'FLOORS', '' ),
		'rc_buildyear'           => array( 'field_5adf421ad58d5', 'RC_BUILDYEAR', '' ),
		'free_date'              => array( 'field_5adf412db04b9', 'ASSIGNMENT.FREE_DATE', '' ),
		'free_type'              => array( 'field_5b426f97ff067', 'ASSIGNMENT.FREE_TYPE', '' ),
		'condition_class'        => array( 'field_5adf3f2d9132d', 'CONDITION_CLASS', '' ),
		'rc_housemanager'        => array( 'field_5adf3f3c9132e', 'RC_HOUSEMANAGER', '' ),
		'otherspaces'            => array( 'field_5adf4036549d4', 'OTHERSPACES', '' ),
		'flat_structure'         => array( 'field_5adf4075109af', 'FLAT_STRUCTURE', '' ),
		'flattype'               => array( 'field_5adf4086109b0', 'FLATTYPE', '' ),
		'living_area_m2'         => array( 'field_5adf4093109b1', 'LIVING_AREA_M2', ' m²' ),
		'total_area_m2'          => array( 'field_5adf41b8b04c0', 'TOTAL_AREA_M2', ' m²' ),
		'realtytype'             => array( 'field_5adf40f5b04b5', 'REALTYTYPE', '' ),
		'itemgroup'              => array( 'field_5adf410bb04b6', 'ITEMGROUP', '' ),
		'smokingallowed_flag'    => array( 'field_5adf4176b04bb', 'ASSIGNMENT.SMOKINGALLOWED_FLAG', '' ),
		'petsallowed_flag'       => array( 'field_5adf4183b04bc', 'ASSIGNMENT.PETSALLOWED_FLAG', '' ),
		'rent'                   => array( 'field_5adf416ab04ba', 'ASSIGNMENT.RENT', ' &euro; / kk' ),
		'charges_water'          => array( 'field_5adf41c2b04c1', 'CHARGES_WATER', ' &euro; / kk / hlo' ),
		'watercharge_type'       => array( 'field_5adf4120b04b8', 'WATERCHARGE_TYPE', '' ),
		'charges_other'          => array( 'field_5adf3ee45d0fa', 'CHARGES_OTHER', '' ),
		'quarantee'              => array( 'field_5adf418eb04bd', 'ASSIGNMENT.QUARANTEE', '' ),
		'lease_ends'             => array( 'field_5adf419fb04be', 'ASSIGNMENT.LEASE_ENDS', '' ),
		'lease_ends_fornow'      => array( 'field_5adf41abb04bf', 'ASSIGNMENT.LEASE_ENDS_FORNOW', '' ),
		'kitchenothersequipment' => array( 'field_5adf44f6d6eb1', 'REALTYOPTIONS.KITCHENOTHERSEQUIPMENT', '' ),
		'collection'             => array( 'field_5adf450dd6eb2', 'REALTYOPTIONS.COLLECTION', '' ),
		'stove'                  => array( 'field_5adf452bd6eb3', 'REALTYOPTIONS.STOVE', '' ),
		'bathroomfixture'        => array( 'field_5adf4534d6eb4', 'REALTYOPTIONS.BATHROOMFIXTURE', '' ),
		'heating'                => array( 'field_5adf4541d6eb5', 'REALTYOPTIONS.HEATING', '' ),
		'bathroomwall'           => array( 'field_5adf454bd6eb6', 'REALTYOPTIONS.BATHROOMWALL', '' ),
		'realtycompany'          => array( 'field_5adf4557d6eb7', 'REALTYOPTIONS.REALTYCOMPANY', '' ),
		'bathroomfloor'          => array( 'field_5adf4562d6eb8', 'REALTYOPTIONS.BATHROOMFLOOR', '' ),
		'othermaintainroom'      => array( 'field_5adf456bd6eb9', 'REALTYOPTIONS.OTHERMAINTAINROOM', '' ),
		'fridgeandfreezer'       => array( 'field_5adf4575d6eba', 'REALTYOPTIONS.FRIDGEANDFREEZER', '' ),
		'kitchenfloor'           => array( 'field_5adf457ed6ebb', 'REALTYOPTIONS.KITCHENFLOOR', '' ),
		'livingroomfloor'        => array( 'field_5adf458ad6ebc', 'REALTYOPTIONS.LIVINGROOMFLOOR', '' ),
		'lon'                    => array( 'field_5adf459fd6ebd', 'LON', '' ),
		'lat'                    => array( 'field_5adf45b3d6ebe', 'LAT', '' ),
	);

	private const NUMBER       = 'field_5ae03d151c442';
	private const INDEXED_AT   = 'field_5adf44ead6eb0';
	private const PRESENTATION = 'field_5adf40a1109b2';
	private const IMAGES       = 'field_5adf3fc629d97';
	private const IMAGE_URL    = 'field_5adf3feb29d99';
	private const GALLERY      = 'field_5ae70d0f51fc0';

	public static function register(): void {
		add_action( 'acf/include_fields', array( self::class, 'register_group' ), 20 );
	}

	/** Only where the site has no such field group of its own. */
	public static function register_group(): void {
		if ( ! acf_get_field_group( self::GROUP ) ) {
			acf_add_local_field_group( self::group() );
		}
	}

	/** Writes everything but the time of the change, which mark_current() writes when all is done. */
	public static function write( int $listing, array $kivi ): void {
		update_field( self::NUMBER, (int) $kivi['REALTY_UNIQUE_NO'], $listing );
		foreach ( self::TEXTS as list( $key, $path, $unit ) ) {
			$value = self::text( self::at( $kivi, $path ) );
			update_field( $key, wp_slash( '' === $value ? '' : $value . $unit ), $listing );
		}
		update_field( self::PRESENTATION, wp_slash( self::presentation( $kivi ) ), $listing );
		update_field( 'kansikuva_alaotsikko', wp_slash( implode( ', ', array_filter( array( self::text( $kivi['TOWN'] ?? '' ), self::text( $kivi['QUARTEROFTOWN'] ?? '' ) ), 'strlen' ) ) ), $listing );
		update_field(
			self::IMAGES,
			array_map(
				static fn( string $url ): array => array( self::IMAGE_URL => wp_slash( $url ) ),
				// Safe to print, like the other fields. The download uses the address as Kivi gave it.
				array_values( array_filter( array_map( static fn( array $image ): string => esc_url( $image['url'], array( 'https' ) ), Covk_Images::wanted( $kivi ) ?? array() ) ) )
			),
			$listing
		);
	}

	public static function is_current( int $listing, array $kivi ): bool {
		$indexed_at = self::text( $kivi['_indexedAt'] ?? '' );
		return '' !== $indexed_at && (string) get_post_meta( $listing, 'indexedat', true ) === $indexed_at;
	}

	public static function mark_current( int $listing, array $kivi ): void {
		update_field( self::INDEXED_AT, wp_slash( self::text( $kivi['_indexedAt'] ?? '' ) ), $listing );
	}

	public static function title( array $kivi ): string {
		$area = self::text( $kivi['TOTAL_AREA_M2'] ?? '' );
		return implode( ', ', array_filter( array( mb_ucfirst( self::text( $kivi['REALTYTYPE'] ?? '' ) ), '' === $area ? '' : $area . ' m²' ), 'strlen' ) );
	}

	/**
	 * The description may hold formatting, nothing that runs. It becomes the
	 * content of the listing, where WordPress would run shortcodes and blocks
	 * (written as comments), so neither is left in it.
	 */
	public static function presentation( array $kivi ): string {
		$text = $kivi['PRESENTATION'] ?? '';
		$text = is_scalar( $text ) ? (string) preg_replace( '/<!--.*?-->/s', '', (string) $text ) : '';
		return str_replace( array( '<!--', '[', ']' ), array( '&lt;!--', '&#91;', '&#93;' ), wp_kses_post( $text ) );
	}

	private static function at( array $kivi, string $path ): mixed {
		foreach ( explode( '.', $path ) as $key ) {
			$kivi = is_array( $kivi ) ? $kivi[ $key ] ?? '' : '';
		}
		return $kivi;
	}

	/**
	 * Plain text as HTML, because themes print the values as they are, also
	 * into attributes. A list becomes "a, b".
	 */
	private static function text( mixed $value ): string {
		if ( is_array( $value ) ) {
			return implode( ', ', array_filter( array_map( static fn( mixed $item ): string => is_scalar( $item ) ? self::text( $item ) : '', $value ), 'strlen' ) );
		}
		return is_scalar( $value ) ? esc_html( wp_strip_all_tags( (string) $value ) ) : '';
	}

	private static function group(): array {
		$field  = static fn( string $key, string $name, string $label, string $type, string $width = '', array $more = array() ): array => array(
			'key'     => $key,
			'name'    => $name,
			'label'   => $label,
			'type'    => $type,
			'wrapper' => array( 'width' => $width ),
			...$more,
		);
		$fields = array(
			$field(
				'field_5adf3e5c51384',
				'',
				__( 'Selite', 'circleone-vuokrakohteet' ),
				'message',
				'',
				array( 'message' => __( 'Nämä tiedot tulevat Kivi-järjestelmästä, ja seuraava päivitys kirjoittaa niiden yli. Tee muutokset Kiveen.', 'circleone-vuokrakohteet' ) )
			),
			$field( self::NUMBER, 'realty_unique_no', 'realty_unique_no', 'number', '50' ),
			$field( self::INDEXED_AT, 'indexedat', 'indexedAt', 'text', '50' ),
		);
		foreach ( self::TEXTS as $name => list( $key ) ) {
			$fields[] = $field( $key, $name, strtoupper( $name ), 'text', '33' );
		}
		$fields[] = $field( self::PRESENTATION, 'presentation', 'PRESENTATION', 'textarea' );
		$fields[] = $field(
			self::IMAGES,
			'images',
			'IMAGES',
			'repeater',
			'',
			array(
				'layout'       => 'table',
				'button_label' => __( 'Lisää rivi', 'circleone-vuokrakohteet' ),
				'sub_fields'   => array( $field( self::IMAGE_URL, 'image_url', 'IMAGE_URL', 'text', '100' ) ),
			)
		);
		$fields[] = $field( self::GALLERY, 'vuokrakohde_kuvagalleria', __( 'Kuvagalleria', 'circleone-vuokrakohteet' ), 'gallery', '', array( 'return_format' => 'id' ) );

		return array(
			'key'        => self::GROUP,
			'title'      => __( 'Vuokrakohteen KIVI-tiedot', 'circleone-vuokrakohteet' ),
			'fields'     => $fields,
			'location'   => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => Covk_Content::LISTING,
					),
				),
			),
			'menu_order' => 2,
		);
	}
}
