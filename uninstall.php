<?php

/**
 * Removes only the plugin's own status and caches. Listings, their fields and
 * their pictures stay.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-covk-updater.php';

delete_option( 'covk_status' );
( new Covk_Updater( __DIR__ . '/circleone-vuokrakohteet.php', 'CircleOneFI/circleone-vuokrakohteet' ) )->forget();
