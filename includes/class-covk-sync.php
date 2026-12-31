<?php
/**
 * Keeps the listings in step with Kivi. run() is the whole sync: WordPress's
 * schedule, the administrator's button and WP-CLI all call it.
 *
 * Listings first, pictures after them: a server that cannot store pictures
 * still gets the right rents and dates.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Covk_Sync {

	public const HOOK = 'covk_sync';

	/** Goes on with the pictures, without asking Kivi. */
	public const IMAGES_HOOK = 'covk_images';

	public const STATUS = 'covk_status';

	/** Function and schedule of the sync that themes used to carry. While it is loaded, this one waits. */
	private const OLD_FUNCTION = 'kivi_paivitys';
	private const OLD_HOOK     = 'update_kivi_kohteet';

	/** Seconds a scheduled run downloads pictures before it leaves the rest to the next one. */
	private const SECONDS = 60;

	public static function register(): void {
		add_action( self::HOOK, array( self::class, 'run' ), 10, 0 );
		add_action( self::IMAGES_HOOK, array( self::class, 'continue_images' ), 10, 0 );
		add_action( 'init', array( self::class, 'schedule' ), 30 );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'hourly', self::HOOK );
		}
		if ( ! self::old_sync_is_loaded() && wp_next_scheduled( self::OLD_HOOK ) ) {
			wp_clear_scheduled_hook( self::OLD_HOOK );
		}
	}

	/** Why the sync cannot run at all: "old_sync", "credentials" or "". */
	public static function obstacle(): string {
		return match ( true ) {
			self::old_sync_is_loaded()        => 'old_sync',
			! Covk_Kivi::has_credentials()    => 'credentials',
			default                           => '',
		};
	}

	/**
	 * One whole sync. Returns its status, which status() also remembers.
	 *
	 * @param int $seconds How long pictures are downloaded.
	 */
	public static function run( int $seconds = self::SECONDS ): array {
		$obstacle = self::obstacle();
		if ( '' !== $obstacle ) {
			return self::remember( array( 'result' => $obstacle ) );
		}
		return self::alone(
			static function () use ( $seconds ): array {
				$answer = Covk_Kivi::fetch();
				if ( 'ok' !== $answer['result'] ) {
					return self::remember( array( 'result' => $answer['result'] ) + self::update_images( self::queue_missing(), $seconds ) );
				}
				$status = self::update_listings( $answer['listings'] );
				return self::remember( $status + self::update_images( self::listings(), $seconds ) );
			}
		);
	}

	/**
	 * Without an answer from Kivi, pictures missing from the site are still
	 * fetched: their addresses are known from the last answer.
	 *
	 * @return array<int, int> Every synced listing.
	 */
	private static function queue_missing(): array {
		$listings = self::listings();
		foreach ( $listings as $id ) {
			if ( ! Covk_Images::is_complete( $id ) ) {
				update_post_meta( $id, Covk_Images::PENDING, '1' );
			}
		}
		return $listings;
	}

	/** Pictures the last run had no time for. */
	public static function continue_images(): array {
		if ( self::old_sync_is_loaded() ) {
			return array( 'result' => 'old_sync' );
		}
		return self::alone(
			static function (): array {
				$pending = array_filter( self::listings(), static fn( int $id ): bool => '' !== (string) get_post_meta( $id, Covk_Images::PENDING, true ) );
				$images  = self::update_images( $pending, self::SECONDS );
				$status  = self::status();

				$images['images_saved'] += (int) ( $status['images_saved'] ?? 0 );
				return self::remember( $images + $status );
			}
		);
	}

	/** The last run: result, time, counts and what went wrong. Empty before the first run. */
	public static function status(): array {
		$status = get_option( self::STATUS );
		return is_array( $status ) ? $status : array();
	}

	/** Every synced listing by its number in Kivi. @return array<int, int> */
	public static function listings(): array {
		$listings = array();
		foreach ( self::posts() as $id => $number ) {
			$listings[ $number ] ??= $id;
		}
		return $listings;
	}

	/* ------------------------------------------------------------ listings */

	/** Adds, updates and removes, so that the site has exactly what Kivi has. */
	private static function update_listings( array $kivi ): array {
		$counts   = array(
			'result'  => 'ok',
			'total'   => count( $kivi ),
			'added'   => 0,
			'updated' => 0,
			'removed' => 0,
		);
		$existing = array();
		foreach ( self::posts() as $id => $number ) {
			if ( isset( $kivi[ $number ] ) && ! isset( $existing[ $number ] ) ) {
				$existing[ $number ] = $id;
			} else {
				wp_delete_post( $id, true ); // gone from Kivi, or a second copy
				++$counts['removed'];
			}
		}

		foreach ( $kivi as $number => $listing ) {
			$id = $existing[ $number ] ?? 0;
			if ( 0 === $id ) {
				$id = self::add( $number, $listing );
				if ( 0 === $id ) {
					continue;
				}
				++$counts['added'];
				$changed = true;
			} else {
				$changed = ! Covk_Fields::is_current( $id, $listing );
				if ( $changed ) {
					self::update( $id, $listing );
					++$counts['updated'];
				}
			}
			// Addresses may be new on every answer: an unchanged, complete listing keeps the ones it has.
			$wanted = Covk_Images::wanted( $listing );
			if ( null !== $wanted && ( $changed || '' === get_post_meta( $id, Covk_Images::WANTED, true ) || ! Covk_Images::is_complete( $id ) ) ) {
				update_post_meta( $id, Covk_Images::WANTED, wp_slash( $wanted ) );
				update_post_meta( $id, Covk_Images::PENDING, '1' );
			}
			if ( $changed ) {
				Covk_Fields::write( $id, $listing );
				Covk_Fields::mark_current( $id, $listing ); // last: a run that dies before this is repeated
			}
		}
		return $counts;
	}

	private static function add( int $number, array $listing ): int {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => Covk_Content::LISTING,
					'post_status'  => 'publish',
					'post_author'  => 0,
					'post_title'   => Covk_Fields::title( $listing ),
					'post_content' => Covk_Fields::presentation( $listing ),
					'meta_input'   => array( 'realty_unique_no' => $number ), // with the post, so that a listing is never without it
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			/**
			 * Language of a new listing where Polylang is active.
			 *
			 * @param string $language Language code, the site's default language.
			 */
			$language = (string) apply_filters( 'covk_listing_language', (string) pll_default_language() );
			if ( '' !== $language ) {
				pll_set_post_language( $id, $language );
			}
		}
		return (int) $id;
	}

	/** In place: the address of the listing stays. */
	private static function update( int $id, array $listing ): void {
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_title'   => Covk_Fields::title( $listing ),
					'post_content' => Covk_Fields::presentation( $listing ),
				)
			)
		);
	}

	/**
	 * Listings that came from Kivi: id => number, published first and then the
	 * newest. A post without a number did not, and is never deleted.
	 *
	 * @return array<int, int>
	 */
	private static function posts(): array {
		$found = array();
		foreach ( array( array( 'publish' ), array( 'draft', 'pending', 'private', 'future' ) ) as $statuses ) {
			$ids = get_posts(
				array(
					'post_type'      => Covk_Content::LISTING,
					'post_status'    => $statuses,
					'posts_per_page' => -1,
					'orderby'        => 'ID',
					'order'          => 'DESC',
					'fields'         => 'ids',
					'lang'           => '', // Polylang: every language
				)
			);
			foreach ( $ids as $id ) {
				$number = (int) get_post_meta( (int) $id, 'realty_unique_no', true );
				if ( $number > 0 ) {
					$found[ (int) $id ] = $number;
				}
			}
		}
		return $found;
	}

	/* ------------------------------------------------------------ pictures */

	private static function update_images( array $listings, int $seconds ): array {
		$images = new Covk_Images( microtime( true ) + $seconds );
		foreach ( $listings as $id ) {
			if ( '' !== (string) get_post_meta( $id, Covk_Images::PENDING, true ) ) {
				$images->sync( $id );
			}
			if ( '' !== $images->stopped ) {
				break; // the rest are still marked as pending
			}
		}
		if ( 'time' === $images->stopped ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::IMAGES_HOOK );
		}
		return array(
			'images_saved'   => $images->saved,
			'images_failed'  => $images->failed,
			'images_stopped' => $images->stopped,
			'storage'        => 'storage' === $images->stopped ? self::storage( $images->storage_error ) : array(),
		);
	}

	/** What an administrator needs to find out why nothing can be saved. */
	private static function storage( string $error ): array {
		$folder = (string) ( wp_upload_dir( null, false )['path'] ?? '' );
		$free   = function_exists( 'disk_free_space' ) && is_dir( $folder ) ? @disk_free_space( $folder ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- some hosts forbid it
		return array(
			'error'    => $error,
			'folder'   => $folder,
			'writable' => wp_is_writable( $folder ),
			'free'     => false === $free ? null : (int) $free,
		);
	}

	/* ------------------------------------------------------------ helpers */

	private static function old_sync_is_loaded(): bool {
		return function_exists( self::OLD_FUNCTION );
	}

	/**
	 * Runs $work unless another run is going on. The database holds the lock
	 * for this connection, so one that dies does not leave it behind.
	 */
	private static function alone( callable $work ): array {
		global $wpdb;
		$name = 'covk_' . md5( DB_NAME . $wpdb->prefix );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a lock, not data
			return array( 'result' => 'busy' );
		}
		try {
			return $work();
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a lock, not data
		}
	}

	/** Stores the status, and writes one line to the error log when something is wrong. */
	private static function remember( array $status ): array {
		$status = array( 'time' => time() ) + $status;
		update_option( self::STATUS, $status, false );
		$problem = Covk_Admin::problem( $status );
		if ( '' !== $problem ) {
			error_log( 'CircleOne Vuokrakohteet: ' . $problem ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- one line in a run
		}
		return $status;
	}
}
