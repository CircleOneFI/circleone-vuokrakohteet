<?php
declare(strict_types=1);

test(
	'hallintasivu kertoo kohteittain, montako kuvaa puuttuu',
	function () {
		kivi_answers( array( listing( 7, array( picture( 'a', 1 ), picture( 'b', 2 ) ) ) ) );
		$GLOBALS['covk_test_http'][ picture_url( 'b' ) ]['code'] = 404;
		Covk_Sync::run();
		ob_start();
		Covk_Admin::page();
		$page = (string) ob_get_clean();
		assert_contains( '<td>2</td><td>1 (puuttuu)</td>', $page );
		assert_contains( 'kuvia jäi saamatta: 1', $page );
	}
);

test(
	'painike ajaa synkkauksen vain ylläpitäjälle, jolla on voimassa oleva lomake',
	function () {
		kivi_answers( array( listing( 7 ) ) );
		$press = static function (): string {
			try {
				do_action( 'admin_post_covk_run' );
				return 'ok';
			} catch ( RuntimeException $e ) {
				return $e->getMessage();
			}
		};
		assert_same( 'nonce', $press() );
		$_POST['_wpnonce']     = 'covk_run';
		$GLOBALS['wpt']['can'] = false;
		assert_same( 'wp_die', $press() );
		assert_same( 0, requests() );
		$GLOBALS['wpt']['can'] = true;
		assert_same( 'ok', $press() );
		assert_true( site_listing( 7 ) > 0 );
		assert_contains( 'covk=run', $GLOBALS['wpt']['redirect'] );
	}
);

test(
	'irrallisten kuvien poisto vaatii vahvistuksen eikä koske muuhun mediaan',
	function () {
		$orphan = old_picture( 'kivikohde_1_x.jpg' );
		$other  = old_picture( 'logo.jpg' );
		$used   = old_picture( 'kivikohde_2_x.jpg' );
		$page   = wp_insert_post( array( 'post_type' => 'page' ) );
		set_post_thumbnail( $page, $used );
		$listed            = old_listing( 7, 1 );
		$_POST['_wpnonce'] = 'covk_clean';
		do_action( 'admin_post_covk_clean' );
		assert_same( array(), $GLOBALS['wpt']['deleted'] );
		$_POST['covk_confirm'] = '1';
		do_action( 'admin_post_covk_clean' );
		assert_same( array( $orphan ), $GLOBALS['wpt']['deleted'] );
		assert_true( null !== get_post( $other ) && null !== get_post( $used ) && null !== get_post( $listed ) );
	}
);
