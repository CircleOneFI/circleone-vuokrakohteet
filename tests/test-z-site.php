<?php
declare(strict_types=1);

test(
	'sivuston oma sisältötyyppi ja kenttäryhmä pidetään, muuten lisäosa tuo ne',
	function () {
		assert_same( 'vuokrakohteet', $GLOBALS['wpt']['post_types']['vuokrakohde']['rest_base'] );
		$group = $GLOBALS['wpt']['acf']['group_5adf3e46c3045'];
		assert_same( 49, count( $group['fields'] ) );
		assert_same( 49, count( array_unique( array_column( $group['fields'], 'key' ) ) ) );

		$GLOBALS['wpt']['post_types']['vuokrakohde']  = 'teeman oma';
		$GLOBALS['wpt']['acf']['group_5adf3e46c3045'] = 'sivuston oma';
		Covk_Content::register_post_type();
		Covk_Fields::register_group();
		assert_same( 'teeman oma', $GLOBALS['wpt']['post_types']['vuokrakohde'] );
		assert_same( 'sivuston oma', $GLOBALS['wpt']['acf']['group_5adf3e46c3045'] );
	}
);

test(
	'ajastus: tunneittain, ja vanhan synkkauksen ajastus poistuu',
	function () {
		assert_true( false !== wp_next_scheduled( 'covk_sync' ) );
		wp_schedule_event( 1, 'hourly', 'update_kivi_kohteet' );
		do_action( 'init' );
		assert_same( false, wp_next_scheduled( 'update_kivi_kohteet' ) );
		covk_deactivate();
		assert_same( false, wp_next_scheduled( 'covk_sync' ) );
	}
);

// Last: a function cannot be taken away again.
test(
	'teeman vanha synkkaus ladattuna: tämä odottaa eikä koske sen ajastukseen',
	function () {
		kivi_answers( array( listing( 7 ) ) );
		eval( 'function kivi_paivitys() {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- a theme that defines it
		wp_schedule_event( 1, 'hourly', 'update_kivi_kohteet' );
		do_action( 'init' );
		assert_same( 'old_sync', Covk_Sync::run()['result'] );
		assert_same( 0, requests() );
		assert_same( 1, wp_next_scheduled( 'update_kivi_kohteet' ) );
		assert_contains( 'vanha Kivi-synkkaus', admin_notices() );
	}
);
