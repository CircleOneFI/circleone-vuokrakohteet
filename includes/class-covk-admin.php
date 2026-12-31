<?php
/**
 * The Kivi page under the listings: how the last run went, the pictures of
 * each listing, a button to run the sync and one to remove old pictures.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Covk_Admin {

	private const PAGE       = 'covk-kivi';
	private const CAPABILITY = 'manage_options';

	/** Seconds one press of a button may take. */
	private const SECONDS = 20;

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_init', array( self::class, 'notices' ) );
		add_action( 'admin_post_covk_run', array( self::class, 'run' ) );
		add_action( 'admin_post_covk_clean', array( self::class, 'clean' ) );
	}

	public static function add_page(): void {
		add_submenu_page( 'edit.php?post_type=' . Covk_Content::LISTING, __( 'Kivi-synkkaus', 'circleone-vuokrakohteet' ), __( 'Kivi-synkkaus', 'circleone-vuokrakohteet' ), self::CAPABILITY, self::PAGE, array( self::class, 'page' ) );
	}

	/** What stops the sync, or stops pictures, is told on every page of the admin. */
	public static function notices(): void {
		$obstacle = Covk_Sync::obstacle();
		$status   = '' !== $obstacle ? array( 'result' => $obstacle ) : Covk_Sync::status();
		if ( in_array( $status['result'] ?? '', array( 'old_sync', 'credentials', 'login' ), true ) || 'storage' === ( $status['images_stopped'] ?? '' ) ) {
			// A remembered obstacle that is gone is not news.
			if ( '' !== $obstacle || ! in_array( $status['result'], array( 'old_sync', 'credentials' ), true ) ) {
				covk_notice( self::problem( $status ) );
			}
		}
	}

	/** What is wrong and what to do, or "". Never holds the credentials. */
	public static function problem( array $status ): string {
		$kivi = match ( $status['result'] ?? '' ) {
			'old_sync'    => __( 'teemassa on vielä vanha Kivi-synkkaus. Poista sen lataus teemasta, niin tämä lisäosa aloittaa.', 'circleone-vuokrakohteet' ),
			'credentials' => __( 'lisää tiedostoon wp-config.php vakiot CIRCLEONE_KIVI_USERNAME ja CIRCLEONE_KIVI_PASSWORD.', 'circleone-vuokrakohteet' ),
			'login'       => __( 'Kivi ei hyväksynyt tunnuksia. Tarkista vakiot tiedostosta wp-config.php. Kohteita ei muutettu.', 'circleone-vuokrakohteet' ),
			'limit'       => __( 'Kiven hakuraja on täynnä. Seuraava ajo yrittää uudelleen. Kohteita ei muutettu.', 'circleone-vuokrakohteet' ),
			'unreachable' => __( 'Kiveen ei saatu yhteyttä. Seuraava ajo yrittää uudelleen. Kohteita ei muutettu.', 'circleone-vuokrakohteet' ),
			'error', 'invalid' => __( 'Kivi antoi virheellisen vastauksen. Seuraava ajo yrittää uudelleen. Kohteita ei muutettu.', 'circleone-vuokrakohteet' ),
			'empty'       => __( 'Kivi antoi tyhjän luettelon. Kohteita ei poistettu.', 'circleone-vuokrakohteet' ),
			default       => '',
		};
		$pictures = self::picture_problem( $status );
		return '' === $kivi || '' === $pictures ? $kivi . $pictures : $kivi . ' ' . ucfirst( $pictures );
	}

	private static function picture_problem( array $status ): string {
		if ( 'storage' === ( $status['images_stopped'] ?? '' ) ) {
			return self::storage_problem( $status['storage'] );
		}
		if ( 'download' === ( $status['images_stopped'] ?? '' ) ) {
			return __( 'kuvien lataus Kivestä epäonnistui monta kertaa peräkkäin, joten se keskeytettiin. Seuraava ajo yrittää uudelleen.', 'circleone-vuokrakohteet' );
		}
		if ( ( $status['images_failed'] ?? 0 ) > 0 ) {
			/* translators: %d: number of pictures */
			return sprintf( __( 'kuvia jäi saamatta: %d. Seuraava ajo yrittää uudelleen.', 'circleone-vuokrakohteet' ), $status['images_failed'] );
		}
		return '';
	}

	private static function storage_problem( array $storage ): string {
		$advice = $storage['writable']
			? __( 'PHP:n mukaan kansioon saa kirjoittaa, joten tarkista palvelimen hallinnasta tilin levykiintiö ja tiedostojen enimmäismäärä.', 'circleone-vuokrakohteet' )
			: __( 'PHP ei saa kirjoittaa kansioon: tarkista kansion omistaja ja oikeudet.', 'circleone-vuokrakohteet' );
		$free   = null === $storage['free'] ? '' : ' ' . sprintf(
			/* translators: %s: size, such as 12 GB */
			__( 'Levyllä on vapaana %s.', 'circleone-vuokrakohteet' ),
			size_format( $storage['free'] ) ?: '0 B'
		);
		/* translators: 1: folder, 2: error message */
		return sprintf( __( 'kuvia ei voi tallentaa kansioon %1$s (%2$s), joten niiden lataus keskeytettiin.', 'circleone-vuokrakohteet' ), $storage['folder'], $storage['error'] ) . ' ' . $advice . $free;
	}

	/* ------------------------------------------------------------ buttons */

	public static function run(): void {
		self::check( 'covk_run' );
		$status = Covk_Sync::run( self::SECONDS );
		self::back( 'busy' === $status['result'] ? 'busy' : 'run' );
	}

	public static function clean(): void {
		self::check( 'covk_clean' );
		if ( empty( $_POST['covk_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in check()
			self::back( 'confirm' );
			return;
		}
		Covk_Images::delete_orphans( microtime( true ) + self::SECONDS );
		self::back( 'clean' );
	}

	private static function check( string $action ): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sinulla ei ole oikeutta tähän.', 'circleone-vuokrakohteet' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	private static function back( string $done ): void {
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Covk_Content::LISTING . '&page=' . self::PAGE . '&covk=' . $done ) );
		if ( ! defined( 'COVK_TESTS' ) ) {
			exit;
		}
	}

	/* ------------------------------------------------------------ page */

	public static function page(): void {
		$status  = Covk_Sync::status();
		$orphans = count( Covk_Images::orphans() );
		$done    = match ( sanitize_key( $_GET['covk'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses a message
			'run'     => __( 'Synkkaus ajettiin.', 'circleone-vuokrakohteet' ),
			'busy'    => __( 'Toinen ajo on kesken. Yritä hetken päästä uudelleen.', 'circleone-vuokrakohteet' ),
			'clean'   => __( 'Irrallisia kuvia poistettiin.', 'circleone-vuokrakohteet' ),
			'confirm' => __( 'Kuvia ei poistettu: vahvista poisto valintaruudulla.', 'circleone-vuokrakohteet' ),
			default   => '',
		};

		echo '<div class="wrap"><h1>' . esc_html__( 'Kivi-synkkaus', 'circleone-vuokrakohteet' ) . '</h1>';
		if ( '' !== $done ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $done ) . '</p></div>';
		}

		echo '<h2>' . esc_html__( 'Viimeisin ajo', 'circleone-vuokrakohteet' ) . '</h2>';
		if ( ! $status ) {
			echo '<p>' . esc_html__( 'Synkkausta ei ole vielä ajettu.', 'circleone-vuokrakohteet' ) . '</p>';
		} else {
			$problem = self::problem( $status );
			echo '<p>' . esc_html( wp_date( 'j.n.Y H.i', $status['time'] ) ) . ': <strong>' . esc_html( '' === $problem ? __( 'onnistui', 'circleone-vuokrakohteet' ) : $problem ) . '</strong></p>';
			if ( isset( $status['total'] ) ) {
				echo '<p>' . esc_html(
					sprintf(
						/* translators: 1: listings in Kivi, 2: added, 3: updated, 4: removed, 5: saved pictures */
						__( 'Kohteita Kivessä %1$d. Lisätty %2$d, päivitetty %3$d, poistettu %4$d. Kuvia tallennettu %5$d.', 'circleone-vuokrakohteet' ),
						$status['total'],
						$status['added'],
						$status['updated'],
						$status['removed'],
						$status['images_saved']
					)
				) . '</p>';
			} elseif ( ( $status['images_saved'] ?? 0 ) > 0 ) {
				/* translators: %d: number of pictures */
				echo '<p>' . esc_html( sprintf( __( 'Puuttuvia kuvia tallennettu %d.', 'circleone-vuokrakohteet' ), $status['images_saved'] ) ) . '</p>';
			}
			if ( 'time' === ( $status['images_stopped'] ?? '' ) ) {
				echo '<p>' . esc_html__( 'Kuvien lataus on kesken ja jatkuu itsestään.', 'circleone-vuokrakohteet' ) . '</p>';
			}
		}
		self::form( 'covk_run', __( 'Aja synkkaus nyt', 'circleone-vuokrakohteet' ), 'primary' );

		echo '<h2>' . esc_html__( 'Kohteiden kuvat', 'circleone-vuokrakohteet' ) . '</h2>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Kohde', 'circleone-vuokrakohteet' ) . '</th><th scope="col">' . esc_html__( 'Kuvia Kivessä', 'circleone-vuokrakohteet' ) . '</th><th scope="col">' . esc_html__( 'Kuvia sivustolla', 'circleone-vuokrakohteet' ) . '</th></tr></thead><tbody>';
		foreach ( Covk_Sync::listings() as $number => $id ) {
			$counts  = Covk_Images::counts( $id );
			$missing = $counts['saved'] < $counts['wanted'] ? ' ' . __( '(puuttuu)', 'circleone-vuokrakohteet' ) : '';
			printf(
				'<tr><td><a href="%1$s">%2$s</a> (%3$d)</td><td>%4$d</td><td>%5$d%6$s</td></tr>',
				esc_url( (string) get_permalink( $id ) ),
				esc_html( get_the_title( $id ) ),
				(int) $number,
				(int) $counts['wanted'],
				(int) $counts['saved'],
				esc_html( $missing )
			);
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Irralliset kuvat', 'circleone-vuokrakohteet' ) . '</h2>';
		/* translators: %d: number of pictures */
		echo '<p>' . esc_html( sprintf( __( 'Aiemman synkkauksen kuvia, joilla ei ole enää kohdetta: %d.', 'circleone-vuokrakohteet' ), $orphans ) ) . '</p>';
		if ( $orphans > 0 ) {
			self::form(
				'covk_clean',
				__( 'Poista irralliset kuvat', 'circleone-vuokrakohteet' ),
				'secondary',
				__( 'Poista nämä kuvat pysyvästi. Jos kuvia on paljon, paina painiketta uudelleen, kunnes määrä on 0.', 'circleone-vuokrakohteet' )
			);
		}
		echo '</div>';
	}

	private static function form( string $action, string $button, string $type, string $confirm = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
		if ( '' !== $confirm ) {
			echo '<p><label><input type="checkbox" name="covk_confirm" value="1" required> ' . esc_html( $confirm ) . '</label></p>';
		}
		submit_button( $button, $type );
		echo '</form>';
	}
}
