<?php
/**
 * The pictures of the listings: downloads the missing ones, removes the ones
 * Kivi no longer has, and gives them to the theme in Kivi's order.
 *
 * One object is one run. When a picture cannot be saved on the server, the
 * run downloads no more of them: the next one would fail the same way.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Covk_Images {

	/** Post meta of a listing: its pictures in Kivi, a list of [url, main] in order. */
	public const WANTED = '_covk_images';

	/** Post meta of a listing whose pictures the last run did not finish. */
	public const PENDING = '_covk_pending';

	/** Post meta of a listing: the picture being handled, left behind only when PHP died on it. */
	private const ATTEMPT = '_covk_attempt';

	/** Post meta of a picture: its address in Kivi. Written last, when the picture is complete. */
	private const SOURCE = '_covk_source';

	/** Start of the file name of every picture the sync makes. */
	private const PREFIX = 'kivikohde_';

	private const TYPES = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	);

	private const MAX_BYTES = 30 * 1024 * 1024;

	private const MAX_FAILURES_IN_ROW = 3;

	public int $saved = 0;

	public int $failed = 0;

	/** Why no more pictures are downloaded in this run: "", "storage", "download" or "time". */
	public string $stopped = '';

	/** What the server answered when a picture could not be saved. */
	public string $storage_error = '';

	private int $failures_in_row = 0;

	private bool $storage_tested = false;

	public function __construct( private readonly float $deadline ) {}

	public static function register(): void {
		add_action( 'before_delete_post', array( self::class, 'delete_with_listing' ) );
		// After a theme's own filters.
		add_filter( 'acf/load_value/name=vuokrakohde_kuvagalleria', array( self::class, 'gallery' ), 20, 2 );
		add_filter( 'acf/format_value/name=vuokrakohde_kuvagalleria', array( self::class, 'gallery_ids' ), 99, 2 );
	}

	/**
	 * The public pictures of a listing as Kivi gives them, in order. Null when
	 * the answer does not say anything about pictures.
	 *
	 * @return ?array<int, array{url: string, main: bool}>
	 */
	public static function wanted( array $listing ): ?array {
		if ( ! is_array( $listing['IMAGES'] ?? null ) ) {
			return null;
		}
		$images = array_values( array_filter( $listing['IMAGES'], static fn( mixed $image ): bool => is_array( $image ) && 1 === (int) ( $image['IMAGE_IV_SELECT_FLAG'] ?? 0 ) && is_string( $image['IMAGE_URL'] ?? null ) && '' !== $image['IMAGE_URL'] ) );
		usort( $images, static fn( array $a, array $b ): int => (int) ( $a['SEQ'] ?? 0 ) <=> (int) ( $b['SEQ'] ?? 0 ) ); // stable: without SEQ the order of the answer stays

		$wanted = array();
		foreach ( $images as $image ) {
			$url              = (string) preg_replace( '#^http://#i', 'https://', $image['IMAGE_URL'] ); // always https
			$wanted[ $url ] ??= array(
				'url'  => $url,
				'main' => 'MAIN' === ( $image['TYPE'] ?? '' ),
			);
		}
		return array_values( $wanted );
	}

	/** Whether every picture of the listing is on the site. */
	public static function is_complete( int $listing ): bool {
		return array() === array_diff( self::wanted_urls( $listing ), self::owned( $listing ) );
	}

	/** @return array{wanted: int, saved: int} */
	public static function counts( int $listing ): array {
		$wanted = self::wanted_urls( $listing );
		return array(
			'wanted' => count( $wanted ),
			'saved'  => count( array_intersect( $wanted, self::owned( $listing ) ) ),
		);
	}

	/** Brings the pictures of one listing up to date, as far as this run gets. */
	public function sync( int $listing ): void {
		$wanted  = get_post_meta( $listing, self::WANTED, true );
		$wanted  = is_array( $wanted ) ? $wanted : array();
		$urls    = array_column( $wanted, 'url' );
		$owned   = array_flip( self::owned( $listing ) );
		$skipped = (string) get_post_meta( $listing, self::ATTEMPT, true ); // PHP died on it last time: leave it for a later run
		if ( '' !== $skipped ) {
			delete_post_meta( $listing, self::ATTEMPT );
			$this->delete_unfinished( $listing, $skipped );
			++$this->failed;
		}

		$unfinished = '' !== $skipped;
		foreach ( $urls as $url ) {
			if ( isset( $owned[ $url ] ) || $url === $skipped ) {
				continue;
			}
			if ( '' === $this->stopped && microtime( true ) >= $this->deadline ) {
				$this->stopped = 'time';
			}
			if ( '' !== $this->stopped ) {
				update_post_meta( $listing, self::PENDING, '1' );
				$this->arrange( $listing, $wanted, $owned );
				return; // old pictures stay until the new ones are here
			}
			$id = $this->download( $url, $listing );
			if ( $id > 0 ) {
				$owned[ $url ] = $id;
			} else {
				$unfinished = true;
			}
		}
		if ( '' !== $this->stopped ) {
			update_post_meta( $listing, self::PENDING, '1' );
		} else {
			delete_post_meta( $listing, self::PENDING );
			if ( ! $unfinished || array_intersect_key( $owned, array_flip( $urls ) ) ) {
				$this->delete_surplus( $listing, $urls );
			}
		}
		$this->arrange( $listing, $wanted, $owned );
	}

	/** Downloads one picture and attaches it to the listing. 0 when it did not work. */
	private function download( string $url, int $listing ): int {
		if ( ! $this->can_store() ) {
			return 0;
		}
		$body = self::fetch( $url );
		$size = '' !== $body ? @getimagesizefromstring( $body ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- warns about a broken picture, which is handled here
		$type = self::TYPES[ $size['mime'] ?? '' ] ?? '';
		if ( '' === $type ) {
			++$this->failed;
			if ( ++$this->failures_in_row >= self::MAX_FAILURES_IN_ROW ) {
				$this->stopped = 'download';
			}
			return 0;
		}
		$this->failures_in_row = 0;

		update_post_meta( $listing, self::ATTEMPT, wp_slash( $url ) );
		$id = $this->store( $url, $body, $type, $listing );
		delete_post_meta( $listing, self::ATTEMPT );
		return $id;
	}

	/** The answer to a request that never leaves https, not even when redirected. "" when it did not work. */
	private static function fetch( string $url ): string {
		for ( $redirects = 0; $redirects <= 3; $redirects++ ) {
			if ( ! str_starts_with( $url, 'https://' ) ) {
				return '';
			}
			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 15,
					'redirection'         => 0,
					'limit_response_size' => self::MAX_BYTES,
				)
			);
			if ( is_wp_error( $response ) ) {
				return '';
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( ! in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
				return 200 === $code ? (string) wp_remote_retrieve_body( $response ) : '';
			}
			$location = wp_remote_retrieve_header( $response, 'location' );
			$url      = is_string( $location ) && '' !== $location ? WP_Http::make_absolute_url( $location, $url ) : '';
		}
		return '';
	}

	private function store( string $url, string $body, string $extension, int $listing ): int {
		$upload = self::write( self::file_name( $listing, $url ) . '.' . $extension, $body );
		if ( $upload['error'] ) {
			return $this->storage_failed( (string) $upload['error'] );
		}
		clearstatcache( true, $upload['file'] );
		if ( filesize( $upload['file'] ) !== strlen( $body ) ) { // a full disk or quota: WordPress does not notice
			wp_delete_file( $upload['file'] );
			return $this->storage_failed( __( 'Tiedosto tallentui vajaana.', 'circleone-vuokrakohteet' ) );
		}
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => $upload['type'],
				'post_title'     => self::file_name( $listing, $url ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$upload['file'],
			$listing,
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $upload['file'] );
			return $this->storage_failed( $id->get_error_message() );
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, self::SOURCE, wp_slash( $url ) );
		++$this->saved;
		return (int) $id;
	}

	/** Tries to write a small file once per run, before anything is downloaded. */
	private function can_store(): bool {
		if ( $this->storage_tested ) {
			return true;
		}
		$this->storage_tested = true;

		$probe = self::write( self::PREFIX . 'testi.jpg', 'testi' );
		if ( $probe['error'] ) {
			$this->storage_failed( (string) $probe['error'] );
			return false;
		}
		clearstatcache( true, $probe['file'] );
		$written = 5 === filesize( $probe['file'] );
		wp_delete_file( $probe['file'] );
		if ( ! $written ) {
			$this->storage_failed( __( 'Tiedosto tallentui vajaana.', 'circleone-vuokrakohteet' ) );
		}
		return $written;
	}

	/** wp_upload_bits(), but an error also says why: WordPress leaves out what the server answered. */
	private static function write( string $name, string $body ): array {
		error_clear_last();
		$file = wp_upload_bits( $name, null, $body );
		if ( $file['error'] ) {
			$reason        = (string) strrchr( error_get_last()['message'] ?? '', ':' ); // "fopen(...): Failed to open stream: Disk quota exceeded"
			$file['error'] = rtrim( (string) $file['error'], '.' ) . $reason;
		}
		return $file;
	}

	private function storage_failed( string $error ): int {
		$this->stopped       = 'storage';
		$this->storage_error = $error;
		++$this->failed;
		return 0;
	}

	/** Order, main picture and cover picture. Writes only what changes. */
	private function arrange( int $listing, array $wanted, array $owned ): void {
		$main = 0;
		foreach ( $wanted as $order => $image ) {
			$id = (int) ( $owned[ $image['url'] ] ?? 0 );
			if ( 0 === $id ) {
				continue;
			}
			if ( (int) get_post( $id )->menu_order !== $order + 1 ) {
				wp_update_post(
					array(
						'ID'         => $id,
						'menu_order' => $order + 1,
					)
				);
			}
			if ( 0 === $main || $image['main'] ) {
				$main = $id;
			}
		}
		if ( $main > 0 ) {
			if ( (int) get_post_thumbnail_id( $listing ) !== $main ) {
				set_post_thumbnail( $listing, $main );
			}
			if ( (int) get_post_meta( $listing, 'kansikuva_kuva', true ) !== $main ) {
				update_field( 'kansikuva_kuva', $main, $listing );
			}
		}
	}

	/** Pictures the sync made for the listing that are not in the list any more, also those of an earlier sync. */
	private function delete_surplus( int $listing, array $urls ): void {
		$owned = self::owned( $listing );
		foreach ( self::attached( $listing ) as $id ) {
			if ( self::is_ours( $id ) && ! in_array( $owned[ $id ] ?? '', $urls, true ) ) {
				self::delete( $id );
			}
		}
	}

	private function delete_unfinished( int $listing, string $url ): void {
		foreach ( self::attached( $listing ) as $id ) {
			if ( '' === (string) get_post_meta( $id, self::SOURCE, true ) && str_starts_with( basename( (string) get_attached_file( $id, true ) ), self::file_name( $listing, $url ) ) ) {
				self::delete( $id );
			}
		}
	}

	/* ------------------------------------------------------------ what WordPress and the theme ask */

	/** A listing takes its pictures along, whoever deletes it: the sync or WP-CLI. */
	public static function delete_with_listing( int $post_id ): void {
		if ( Covk_Content::LISTING !== get_post_type( $post_id ) ) {
			return;
		}
		foreach ( self::attached( $post_id ) as $id ) {
			if ( self::is_ours( $id ) ) {
				self::delete( $id );
			}
		}
	}

	/**
	 * The gallery field is never stored: it is always the pictures the listing
	 * has.
	 */
	public static function gallery( mixed $value, mixed $post_id ): mixed {
		if ( ! is_numeric( $post_id ) || Covk_Content::LISTING !== get_post_type( (int) $post_id ) ) {
			return $value;
		}
		$listing = (int) $post_id;
		// While new pictures are replacing those of an earlier sync, the bigger set is shown, never both.
		$attached = self::attached( $listing );
		$owned    = self::owned( $listing );
		$earlier  = array_filter( $attached, static fn( int $id ): bool => ! isset( $owned[ $id ] ) && self::is_ours( $id ) );
		$hidden   = count( $earlier ) >= count( $owned ) ? array_keys( $owned ) : $earlier;
		return array_values( array_diff( $attached, $hidden ) );
	}

	/** Templates get the ids of the pictures, whatever return format the field has. */
	public static function gallery_ids( mixed $value, mixed $post_id ): mixed {
		return is_numeric( $post_id ) && Covk_Content::LISTING === get_post_type( (int) $post_id ) ? self::gallery( $value, $post_id ) : $value;
	}

	/* ------------------------------------------------------------ pictures without a listing */

	/**
	 * Pictures of the sync that belong to no listing, left by an earlier sync:
	 * one id for each file. A file is in use when any of its copies (see
	 * delete()) has a parent or is somebody's featured or cover picture.
	 *
	 * @return int[]
	 */
	public static function orphans(): array {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- no WordPress query finds a missing parent; read when an administrator opens the page
			$wpdb->prepare(
				"SELECT p.ID AS id, f.meta_value AS file, k.ID AS parent, u.meta_id AS used
				FROM {$wpdb->postmeta} f
				INNER JOIN {$wpdb->posts} p ON p.ID = f.post_id AND p.post_type = 'attachment'
				LEFT JOIN {$wpdb->posts} k ON k.ID = p.post_parent
				LEFT JOIN {$wpdb->postmeta} u ON u.meta_key IN ( '_thumbnail_id', 'kansikuva_kuva' ) AND u.meta_value = CAST( p.ID AS CHAR )
				WHERE f.meta_key = '_wp_attached_file' AND ( f.meta_value LIKE %s OR f.meta_value LIKE %s )
				ORDER BY p.ID",
				'%/' . $wpdb->esc_like( self::PREFIX ) . '%',
				$wpdb->esc_like( self::PREFIX ) . '%'
			)
		);

		$files = array();
		foreach ( $rows as $row ) {
			$in_use              = null !== $row->parent || null !== $row->used;
			$files[ $row->file ] = $in_use ? 0 : $files[ $row->file ] ?? (int) $row->id;
		}
		return array_values( array_filter( $files ) );
	}

	/** Deletes them until the deadline. Returns how many were deleted. */
	public static function delete_orphans( float $deadline ): int {
		$deleted = 0;
		foreach ( self::orphans() as $id ) {
			if ( microtime( true ) >= $deadline ) {
				break;
			}
			self::delete( $id );
			++$deleted;
		}
		return $deleted;
	}

	/* ------------------------------------------------------------ helpers */

	/**
	 * Deletes a picture and its file. Translation plugins make a copy of every
	 * picture for each language, and the copies share the file: it goes only
	 * with the last of them.
	 */
	private static function delete( int $id ): void {
		global $wpdb;
		$file = (string) get_post_meta( $id, '_wp_attached_file', true );
		$ids  = '' === $file ? array() : $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s", $file ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- copies in every language
		foreach ( array_unique( array( $id, ...array_map( 'intval', $ids ) ) ) as $copy ) {
			wp_delete_attachment( $copy, true );
		}
	}

	/** @return int[] Ids of the pictures attached to the listing, in order. */
	private static function attached( int $listing ): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'any',
					'post_mime_type' => 'image',
					'post_parent'    => $listing,
					'posts_per_page' => -1,
					'orderby'        => array(
						'menu_order' => 'ASC',
						'ID'         => 'ASC',
					),
					'fields'         => 'ids',
					'lang'           => '', // Polylang: every language
				)
			)
		);
	}

	/** @return array<int, string> Addresses in Kivi by picture id, only complete pictures. */
	private static function owned( int $listing ): array {
		$owned = array();
		foreach ( self::attached( $listing ) as $id ) {
			$url = (string) get_post_meta( $id, self::SOURCE, true );
			if ( '' !== $url ) {
				$owned[ $id ] = $url;
			}
		}
		return $owned;
	}

	/** @return string[] */
	private static function wanted_urls( int $listing ): array {
		$wanted = get_post_meta( $listing, self::WANTED, true );
		return is_array( $wanted ) ? array_column( $wanted, 'url' ) : array();
	}

	private static function is_ours( int $id ): bool {
		return '' !== (string) get_post_meta( $id, self::SOURCE, true ) || str_starts_with( basename( (string) get_attached_file( $id, true ) ), self::PREFIX );
	}

	private static function file_name( int $listing, string $url ): string {
		return self::PREFIX . $listing . '_' . substr( md5( $url ), 0, 12 );
	}
}
