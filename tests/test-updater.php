<?php
declare(strict_types=1);

const COVK_TEST_FILE     = '/plugins/circleone-vuokrakohteet/circleone-vuokrakohteet.php';
const COVK_TEST_BASE     = 'circleone-vuokrakohteet/circleone-vuokrakohteet.php';
const COVK_TEST_REPO     = 'CircleOneFI/circleone-vuokrakohteet';
const COVK_TEST_DOWNLOAD = 'https://github.com/CircleOneFI/circleone-vuokrakohteet/releases/download/v0.2.0/circleone-vuokrakohteet.zip';

/** A file signed with ssh-keygen -Y sign and a throwaway key. */
function signature_fixture( string $name ): string {
	return (string) file_get_contents( __DIR__ . '/fixtures/signature/' . $name );
}

/** An updater that trusts the throwaway key, and a GitHub with one release, v0.2.0. */
function updater_with_release( string $signature = 'release.sig', array $assets = array( 'circleone-vuokrakohteet.zip', 'circleone-vuokrakohteet.zip.sig' ) ): Covk_Updater {
	$answer                    = static fn( string $body ): array => array(
		'code' => 200,
		'body' => $body,
	);
	$GLOBALS['covk_test_http'] = array(
		'https://api.github.com/repos/' . COVK_TEST_REPO . '/releases/latest' => $answer(
			(string) json_encode(
				array(
					'tag_name' => 'v0.2.0',
					'assets'   => array_map(
						static fn( string $name ): array => array(
							'name'                 => $name,
							'browser_download_url' => dirname( COVK_TEST_DOWNLOAD ) . '/' . $name,
						),
						$assets
					),
				)
			)
		),
		COVK_TEST_DOWNLOAD          => $answer( signature_fixture( 'circleone-vuokrakohteet.zip' ) ),
		COVK_TEST_DOWNLOAD . '.sig' => $answer( signature_fixture( $signature ) ),
	);
	return new Covk_Updater( COVK_TEST_FILE, COVK_TEST_REPO, array( signature_fixture( 'release.pub' ) ) );
}

test(
	'päivitys: uusin allekirjoitettu julkaisu tarjotaan vain tälle lisäosalle',
	function () {
		$update = updater_with_release()->check( false, array(), COVK_TEST_BASE );
		assert_same( '0.2.0', $update['version'] );
		assert_same( 'circleone-signed:' . COVK_TEST_DOWNLOAD, $update['package'] );
		assert_same( false, updater_with_release()->check( false, array(), 'muu/muu.php' ) );
	}
);

test(
	'päivitys: julkaisua ei tarjota ilman allekirjoitusta eikä kun GitHub ei vastaa',
	function () {
		assert_same( false, updater_with_release( 'release.sig', array( 'circleone-vuokrakohteet.zip' ) )->check( false, array(), COVK_TEST_BASE ) );
		wp_reset_world();
		$updater                   = updater_with_release();
		$GLOBALS['covk_test_http'] = array();
		assert_same( false, $updater->check( false, array(), COVK_TEST_BASE ) );
	}
);

test(
	'päivitys: asennetaan vain tämän julkaisun oikealla avaimella allekirjoitettu paketti',
	function () {
		$package = 'circleone-signed:' . COVK_TEST_DOWNLOAD;
		$file    = updater_with_release()->verify_download( false, $package );
		assert_true( is_string( $file ) );
		assert_same( signature_fixture( 'circleone-vuokrakohteet.zip' ), file_get_contents( $file ) );
		unlink( $file );
		foreach ( array( 'other-release.sig', 'other-key.sig', 'wrong-namespace.sig' ) as $signature ) {
			assert_true( is_wp_error( updater_with_release( $signature )->verify_download( false, $package ) ), $signature );
		}
		assert_true( is_wp_error( updater_with_release()->verify_download( false, 'https://example.test/muu.zip', null, array( 'plugin' => COVK_TEST_BASE ) ) ), 'another address for this plugin' );
		assert_same( false, updater_with_release()->verify_download( false, 'https://example.test/muu.zip' ), 'other plugins are left to WordPress' );
	}
);

test(
	'päivitys: Tarkista uudelleen hakee julkaisun heti, vaikka edellinen haku epäonnistui',
	function () {
		$updater = updater_with_release();
		$github  = $GLOBALS['covk_test_http'];
		$updater->register();
		$check = static fn() => $updater->check( false, array(), COVK_TEST_BASE );

		$GLOBALS['covk_test_http'] = array();
		assert_same( false, $check() );
		$GLOBALS['covk_test_http'] = $github;
		do_action( 'load-update-core.php' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- WordPress's name
		assert_same( false, $check(), 'an ordinary visit keeps the cache' );
		$_GET['force-check'] = '1';
		do_action( 'load-update-core.php' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- WordPress's name
		unset( $_GET['force-check'] );
		assert_same( '0.2.0', $check()['version'] );
	}
);
