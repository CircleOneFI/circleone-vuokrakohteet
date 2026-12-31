<?php
declare(strict_types=1);

test(
	'tunnukset puuttuvat: Kiveltä ei kysytä, ja hallinta neuvoo',
	function () {
		assert_same( 'credentials', Covk_Sync::run()['result'] );
		assert_same( 0, requests() );
		assert_contains( 'CIRCLEONE_KIVI_USERNAME', admin_notices() );
	}
);

define( 'CIRCLEONE_KIVI_USERNAME', 'testikayttaja' );
define( 'CIRCLEONE_KIVI_PASSWORD', 'testisalasana' );

test(
	'uusi kohde: tiedot, kaikki julkiset kuvat järjestyksessä ja pääkuva',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'b', 2 ), picture( 'a', 1 ), picture( 'salainen', 3, 'OTHER', 0 ), picture( 'c', 4, 'MAIN' ) ) ) ) );
		$status = Covk_Sync::run();
		$id     = site_listing( 7 );

		assert_same( array( 'ok', 1, 1, 3, '' ), array( $status['result'], $status['total'], $status['added'], $status['images_saved'], $status['images_stopped'] ) );
		assert_same( 'Kerrostalo, 54.5 m²', get_post( $id )->post_title );
		assert_same( 'publish', get_post( $id )->post_status );
		assert_same( '650 &euro; / kk', get_field( 'rent', $id ) );
		assert_same( '54.5 m²', get_field( 'total_area_m2', $id ) );
		assert_same( '', get_field( 'living_area_m2', $id ), 'no unit without a value' );
		assert_same( '0', get_field( 'petsallowed_flag', $id ) );
		assert_same( 'kellari, sauna', get_field( 'otherspaces', $id ) );
		assert_same( 'induktioliesi', get_field( 'stove', $id ) );
		assert_same( 'Mallila, Keskusta', get_field( 'kansikuva_alaotsikko', $id ) );
		assert_same( array( 'a', 'b', 'c' ), shown( 7 ) );
		assert_same( picture_url( 'c' ), get_post_meta( get_post_thumbnail_id( $id ), '_covk_source' ) );
		assert_same( (string) get_post_thumbnail_id( $id ), get_field( 'kansikuva_kuva', $id ) );
		assert_same( 3, count( get_field( 'images', $id ) ) );
		assert_same( 0, requests( 'salainen' ) );
		assert_same( array(), log_lines() );
	}
);

test(
	'muuttumaton kohde: mitään ei ladata uudelleen',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ) ) ) ) );
		Covk_Sync::run();
		requests();
		$status = Covk_Sync::run();
		assert_same( array( 0, 0, 0, 0 ), array( $status['added'], $status['updated'], $status['removed'], $status['images_saved'] ) );
		assert_same( 1, requests(), 'only Kivi itself is asked' );
	}
);

test(
	'muuttunut kohde: sama osoite, vain uusi kuva ladataan ja poistunut poistetaan',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ) ) );
		Covk_Sync::run();
		$id = site_listing( 7 );
		requests();
		kivi_answers(
			array(
				listing(
					7,
					array( picture( 'c', 1 ), picture( 'b', 2 ) ),
					array(
						'_indexedAt' => '2026-12-02T10:00:00',
						'ASSIGNMENT' => array( 'RENT' => 700 ),
					)
				),
			)
		);
		$status = Covk_Sync::run();
		assert_same( $id, site_listing( 7 ) );
		assert_same( 'osoite-' . $id, get_post( $id )->post_name );
		assert_same( '700 &euro; / kk', get_field( 'rent', $id ) );
		assert_same( array( 1, 1 ), array( $status['updated'], $status['images_saved'] ) );
		assert_same( 1, requests( 'kuvat.example.test' ) );
		assert_same( array( 'c', 'b' ), shown( 7 ) );
		assert_same( 4, count( files() ), 'two pictures and their smaller sizes' );
	}
);

test(
	'poistunut kohde vie kuvansa, numeroton kohde ja muu kuva säilyvät',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ) ) ), listing( 8, array( picture( 'b', 1 ) ) ) ) );
		Covk_Sync::run();
		$own   = wp_insert_post(
			array(
				'post_type'   => 'vuokrakohde',
				'post_status' => 'publish',
			)
		);
		$other = old_picture( 'oma.jpg', site_listing( 7 ) );
		kivi_answers( array( listing( 8, array( picture( 'b', 1 ) ) ) ) );
		assert_same( 1, Covk_Sync::run()['removed'] );
		assert_same( 0, site_listing( 7 ) );
		assert_true( null !== get_post( $own ) );
		assert_true( null !== get_post( $other ) );
		assert_same( 3, count( files() ) );
	}
);

test(
	'kohteen poisto hallinnasta poistaa myös kuvat',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ) ) );
		Covk_Sync::run();
		wp_delete_post( site_listing( 7 ), true );
		assert_same( array(), files() );
	}
);

test(
	'kansioon ei voi kirjoittaa: yhtään kuvaa ei ladata, lokiin tulee yksi rivi ja tiedot päivittyvät',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ), listing( 8, array( picture( 'c', 1 ) ) ) ) );
		chmod( $GLOBALS['covk_test_dir'], 0555 );
		$status = Covk_Sync::run();
		assert_same( array( 'ok', 2, 0, 'storage' ), array( $status['result'], $status['added'], $status['images_saved'], $status['images_stopped'] ) );
		assert_contains( 'kivikohde_testi.jpg: Permission denied', $status['storage']['error'] );
		assert_same( 0, requests( 'kuvat.example.test' ) );
		assert_same( '650 &euro; / kk', get_field( 'rent', site_listing( 8 ) ) );
		assert_same( 1, count( log_lines() ) );
		assert_contains( 'oikeudet', log_lines()[0] );
		assert_contains( $GLOBALS['covk_test_dir'], admin_notices() );

		chmod( $GLOBALS['covk_test_dir'], 0755 );
		$status = Covk_Sync::run();
		assert_same( array( 3, '' ), array( $status['images_saved'], $status['images_stopped'] ) );
		assert_same( array( 'a', 'b' ), shown( 7 ) );
		assert_same( '', admin_notices() );
	}
);

test(
	'levy täyttyy kesken: vajaa tiedosto poistetaan ja lataus loppuu, vanhat kuvat jäävät',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ), picture( 'c', 3 ) ) ) ) );
		$old                          = old_listing( 7, 2 );
		$GLOBALS['wpt']['disk_space'] = 2; // the trial file and the first picture
		requests();
		$status = Covk_Sync::run();
		assert_same( 2, requests( 'kuvat.example.test' ), 'the third is not even asked' );
		assert_same( array( 1, 'storage' ), array( $status['images_saved'], $status['images_stopped'] ) );
		assert_contains( 'kiintiö', log_lines()[0] );
		assert_same( 4, count( files() ), 'two old ones, the new one and its smaller size' );
		assert_same( array( '', '' ), shown( 7 ), 'the old pictures are still shown' );
		$GLOBALS['wpt']['disk_space'] = PHP_INT_MAX;
		Covk_Sync::run();
		assert_same( array( 'a', 'b', 'c' ), shown( 7 ) );
		assert_same( 6, count( files() ) );
		assert_same( $old, site_listing( 7 ) );
	}
);

test(
	'vanhan synkkauksen kohde siirtyy: sama osoite, vajaat vanhat kuvat vaihtuvat täydeksi sarjaksi',
	function () {
		$old = old_listing( 7, 1 );
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ) ) );
		Covk_Sync::run();
		assert_same( $old, site_listing( 7 ) );
		assert_same( array( 'a', 'b' ), shown( 7 ) );
		assert_same( 4, count( files() ) );
	}
);

test(
	'yksi viallinen kuva ohitetaan ja yritetään seuraavalla ajolla uudelleen',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ), picture( 'c', 3 ) ) ) ) );
		$GLOBALS['covk_test_http'][ picture_url( 'b' ) ]['body'] = '<html>virhe</html>';
		$status = Covk_Sync::run();
		assert_same( array( 2, 1, '' ), array( $status['images_saved'], $status['images_failed'], $status['images_stopped'] ) );
		assert_same( array( 'a', 'c' ), shown( 7 ) );
		picture( 'b', 2 );
		assert_same( 1, Covk_Sync::run()['images_saved'] );
		assert_same( array( 'a', 'b', 'c' ), shown( 7 ) );
	}
);

test(
	'kolme latausvirhettä peräkkäin lopettaa latauksen',
	function () {
		$pictures = array_map( static fn( int $i ): array => picture( "k$i", $i ), range( 1, 9 ) );
		foreach ( range( 1, 9 ) as $i ) {
			unset( $GLOBALS['covk_test_http'][ picture_url( "k$i" ) ] );
		}
		kivi_answers( array( listing( 7, $pictures ) ) );
		assert_same( 'download', Covk_Sync::run()['images_stopped'] );
		assert_same( 3, requests( 'kuvat.example.test' ) );
		assert_same( 1, count( log_lines() ) );
	}
);

test(
	'Kiven virhe, hakuraja tai tyhjä vastaus ei muuta kohteita',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ) ) ) ) );
		Covk_Sync::run();
		foreach (
			array(
				'limit'   => array( array( 'error' => 'x' ), 429 ),
				'login'   => array( '', 401 ),
				'error'   => array( '', 500 ),
				'invalid' => array( '<html>', 200 ),
				'empty'   => array( array(), 200 ),
			) as $result => list( $body, $code )
		) {
			kivi_answers( $body, $code );
			assert_same( $result, Covk_Sync::run()['result'] );
		}
		kivi_answers( array( array( 'REALTYTYPE' => 'numero puuttuu' ) ) );
		assert_same( 'invalid', Covk_Sync::run()['result'] );
		unset( $GLOBALS['covk_test_http'][ KIVI ] );
		assert_same( 'unreachable', Covk_Sync::run()['result'] );
		assert_same( array( 'a' ), shown( 7 ) );
	}
);

test(
	'Kiven hakuraja täynnä: puuttuvat kuvat haetaan silti, vanhan synkkauksen kuvat säilyvät',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ), listing( 8, array( picture( 'c', 1 ) ) ) ) );
		Covk_Sync::run();
		old_listing( 9, 2 );
		wp_delete_attachment( get_field( 'vuokrakohde_kuvagalleria', site_listing( 7 ) )[0], true );
		assert_same( array( 'b' ), shown( 7 ) );
		requests();
		kivi_answers( '', 429 );
		$status = Covk_Sync::run();
		assert_same( array( 'limit', 1, 0 ), array( $status['result'], $status['images_saved'], $status['images_failed'] ) );
		assert_same( array( 'a', 'b' ), shown( 7 ) );
		assert_same( 1, requests( 'kuvat.example.test' ) );
		assert_same( 2, count( get_field( 'vuokrakohde_kuvagalleria', site_listing( 9 ) ) ) );

		wp_delete_attachment( get_field( 'vuokrakohde_kuvagalleria', site_listing( 7 ) )[0], true );
		chmod( $GLOBALS['covk_test_dir'], 0555 );
		$problem = Covk_Admin::problem( Covk_Sync::run() );
		assert_contains( 'hakuraja on täynnä', $problem );
		assert_contains( ' Kuvia ei voi tallentaa kansioon', $problem );
	}
);

test(
	'aika loppuu: kuvat jatkuvat omalla ajollaan ilman uutta hakua Kivestä',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ), listing( 8, array( picture( 'c', 1 ) ) ) ) );
		$status = Covk_Sync::run( 0 );
		assert_same( array( 2, 0, 'time' ), array( $status['added'], $status['images_saved'], $status['images_stopped'] ) );
		assert_same( array(), log_lines(), 'not a problem' );
		assert_true( false !== wp_next_scheduled( 'covk_images' ) );
		requests();
		do_action( 'covk_images' );
		assert_same( 0, requests( 'kivi.etuovi.com' ) );
		assert_same( array( 'a', 'b' ), shown( 7 ) );
		assert_same( array( 'c' ), shown( 8 ) );
		assert_same( array( 2, 3, '' ), array( Covk_Sync::status()['total'], Covk_Sync::status()['images_saved'], Covk_Sync::status()['images_stopped'] ) );
	}
);

test(
	'kuva, joka kaataa PHP:n, ei pysäytä seuraavaa ajoa eikä jätä tiedostoja',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ) ) );
		$GLOBALS['wpt']['dies_on'] = substr( md5( picture_url( 'a' ) ), 0, 12 );
		try {
			Covk_Sync::run();
			throw new RuntimeException( 'did not die' );
		} catch ( Error $e ) {
			assert_contains( 'memory', $e->getMessage() );
		}
		Covk_Sync::run();
		assert_same( array( 'b' ), shown( 7 ) );
		assert_same( 2, count( files() ) );
	}
);

test(
	'toinen ajo ei ala, kun yksi on kesken',
	function () {
		kivi_answers( array( listing( 7 ) ) );
		$GLOBALS['wpt']['locked'] = true;
		assert_same( 'busy', Covk_Sync::run()['result'] );
		assert_same( 0, requests() );
	}
);

test(
	'kaksoiskappaleista jää julkaistuista uusin',
	function () {
		old_listing( 7, 1 );
		$newest = old_listing( 7, 1 );
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ) ) ) ) );
		assert_same( 1, Covk_Sync::run()['removed'] );
		assert_same( $newest, site_listing( 7 ) );
	}
);

test(
	'Kiven tekstit: ei skriptejä, ja kenoviivat ja lainausmerkit säilyvät',
	function () {
		kivi_answers(
			array(
				listing(
					7,
					array(),
					array(
						'PRESENTATION' => 'C:\\polku "hyvä" <script>alert(1)</script>',
						'STREET'       => 'Tie <b>1</b> "A" \\ B',
					)
				),
			)
		);
		Covk_Sync::run();
		$id = site_listing( 7 );
		assert_same( 'C:\\polku "hyvä" alert(1)', get_post( $id )->post_content );
		assert_same( 'C:\\polku "hyvä" alert(1)', get_field( 'presentation', $id ) );
		assert_same( 'Tie 1 &quot;A&quot; \\ B', get_field( 'street', $id ) );
	}
);

test(
	'tunnukset menevät vain Kivelle eivätkä näy missään',
	function () {
		kivi_answers( '', 401 );
		Covk_Sync::run();
		list( , $args ) = $GLOBALS['covk_requests'][0];
		assert_same( 'Basic ' . base64_encode( 'testikayttaja:testisalasana' ), $args['headers']['Authorization'] );
		assert_same( 0, $args['redirection'] );
		ob_start();
		Covk_Admin::page();
		$seen = ob_get_clean() . admin_notices() . implode( log_lines() ) . json_encode( $GLOBALS['wpt']['options'] );
		assert_contains( 'ei hyväksynyt tunnuksia', $seen );
		foreach ( array( 'testikayttaja', 'testisalasana', base64_encode( 'testikayttaja:testisalasana' ) ) as $secret ) {
			assert_lacks( $secret, $seen );
		}
	}
);

test(
	'Polylangin kielikopiot: ne eivät ole irrallisia, ja poisto vie ne ja tiedoston',
	function () {
		$GLOBALS['wpt']['languages'] = 3;
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ), listing( 8, array( picture( 'c', 1 ) ) ) ) );
		Covk_Sync::run();
		assert_same( array( 'a', 'b' ), shown( 7 ) );
		assert_same( array(), Covk_Images::orphans() );
		kivi_answers( array( listing( 8, array( picture( 'c', 1 ) ) ) ) );
		Covk_Sync::run();
		assert_same( 2, count( files() ) );
		assert_same( 3, count( array_filter( $GLOBALS['wpt']['posts'], static fn( $post ) => 'attachment' === $post->post_type ) ) );
	}
);

test(
	'kuvat haetaan aina https-yhteydellä, myös uudelleenohjauksessa',
	function () {
		$plain              = picture( 'a', 1 );
		$plain['IMAGE_URL'] = str_replace( 'https://', 'http://', $plain['IMAGE_URL'] );
		$pictures           = array( $plain, picture( 'b', 2 ), picture( 'c', 3 ) );
		picture( 'siirretty', 4 );
		$move = static function ( string $name, string $to ): void {
			$GLOBALS['covk_test_http'][ picture_url( $name ) ] = array(
				'code'    => 302,
				'body'    => '',
				'headers' => array( 'location' => $to ),
			);
		};
		$move( 'b', '/siirretty' );
		$move( 'c', 'http://kuvat.example.test/siirretty' );
		kivi_answers( array( listing( 7, $pictures ) ) );
		Covk_Sync::run();
		assert_same( array( 'a', 'b' ), shown( 7 ) );
		assert_same( 0, requests( 'http://' ) );
	}
);

test(
	'Kiven esittelyteksti ei voi ajaa lyhytkoodeja eikä lohkoja',
	function () {
		foreach (
			array(
				'A [koe x="1"] B'                    => 'A &#91;koe x="1"&#93; B',
				'A <!-- wp:koe/lohko /--> B'         => 'A  B',
				'A <!-<!-- x -->- wp:koe/lohko /-->' => 'A &lt;!-- wp:koe/lohko /-->',
			) as $text => $expected
		) {
			wp_reset_world();
			kivi_answers( array( listing( 7, array(), array( 'PRESENTATION' => $text ) ) ) );
			Covk_Sync::run();
			assert_same( $expected, get_post( site_listing( 7 ) )->post_content );
			assert_same( $expected, get_field( 'presentation', site_listing( 7 ) ) );
		}
	}
);

test(
	'Kiven kenttä ei voi lisätä HTML-attribuuttia, ja valmis merkintä ei koodaudu kahdesti',
	function () {
		kivi_answers(
			array(
				listing(
					7,
					array(),
					array(
						'FLAT_STRUCTURE' => '2h" onmouseover="x',
						'REALTYTYPE'     => 'talo" x="',
						'TOWN'           => 'Meri & ranta',
						'QUARTEROFTOWN'  => 'Meri &amp; ranta',
						'OTHERSPACES'    => array( 'sauna"', "k'" ),
					)
				),
			)
		);
		Covk_Sync::run();
		$id = site_listing( 7 );
		assert_same( '2h&quot; onmouseover=&quot;x', get_field( 'flat_structure', $id ) );
		assert_same( 'Talo&quot; x=&quot;, 54.5 m²', get_post( $id )->post_title );
		assert_same( 'Meri &amp; ranta', get_field( 'town', $id ) );
		assert_same( 'Meri &amp; ranta', get_field( 'quarteroftown', $id ) );
		assert_same( 'sauna&quot;, k&#039;', get_field( 'otherspaces', $id ) );
		assert_same( '650 &euro; / kk', get_field( 'rent', $id ) );
	}
);

test(
	'kuvan osoite: kenttään vain turvallinen https-osoite, lataus alkuperäisestä',
	function () {
		$images = array( picture( 'a?x=1&y="><b', 1 ), picture( 'b', 2 ) );

		$images[1]['IMAGE_URL'] = 'javascript:alert(1)';
		kivi_answers( array( listing( 7, $images ) ) );
		Covk_Sync::run();
		assert_same( array( array( 'field_5adf3feb29d99' => picture_url( 'a?x=1&#038;y=b' ) ) ), get_field( 'images', site_listing( 7 ) ) );
		assert_same( 1, requests( 'a?x=1&y="><b' ) );
		assert_same( 0, requests( 'javascript' ) );
	}
);
