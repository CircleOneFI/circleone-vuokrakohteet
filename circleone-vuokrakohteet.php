<?php

/**
 * Plugin Name:       CircleOne Vuokrakohteet
 * Plugin URI:        https://github.com/CircleOneFI/circleone-vuokrakohteet
 * Description:       Hakee vuokrakohteet ja niiden kuvat Kivi-kiinteistöjärjestelmästä ja pitää ne ajan tasalla.
 * Version:           0.1.3
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Requires Plugins:  advanced-custom-fields-pro
 * Author:            CircleOne
 * Author URI:        https://circleone.fi/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       circleone-vuokrakohteet
 * Domain Path:       /languages
 * Update URI:        https://github.com/CircleOneFI/circleone-vuokrakohteet
 *
 * Copyright (C) 2026 CircleOne / Teemu Jönkkäri
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COVK_VERSION', '0.1.3' );
define( 'COVK_FILE', __FILE__ );
define( 'COVK_DIR', __DIR__ );

/**
 * One administrator notice. This file keeps to old PHP syntax: it is the one
 * that has to run, and say what is wrong, on a server that is too old.
 *
 * @param string $message Plain text.
 * @param string $type    Notice type of WordPress: error, warning or info.
 */
function covk_notice( $message, $type = 'error' ) {
	add_action(
		'admin_notices',
		static function () use ( $message, $type ) {
			if ( current_user_can( 'activate_plugins' ) ) {
				printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr( $type ), esc_html( 'CircleOne Vuokrakohteet: ' . $message ) );
			}
		}
	);
}

/** Too old WordPress or PHP: only a notice, and no other file is loaded. */
function covk_platform_is_supported() {
	return is_wp_version_compatible( '7.2' ) && is_php_version_compatible( '8.4' );
}

if ( ! covk_platform_is_supported() ) {
	add_action(
		'init',
		static function () {
			covk_notice( __( 'lisäosa vaatii WordPressin version 7.2 ja PHP:n version 8.4 tai uudemmat. Lisäosa ei ole toiminnassa.', 'circleone-vuokrakohteet' ) );
		}
	);
	return;
}

require_once COVK_DIR . '/includes/class-covk-content.php';
require_once COVK_DIR . '/includes/class-covk-fields.php';
require_once COVK_DIR . '/includes/class-covk-kivi.php';
require_once COVK_DIR . '/includes/class-covk-images.php';
require_once COVK_DIR . '/includes/class-covk-sync.php';
require_once COVK_DIR . '/includes/class-covk-admin.php';
require_once COVK_DIR . '/includes/class-covk-updater.php';

// Updates come from the releases of the public GitHub repository, without a token.
( new Covk_Updater( __FILE__, 'CircleOneFI/circleone-vuokrakohteet' ) )->register();

function covk_has_acf_pro(): bool {
	return defined( 'ACF_PRO' ) && ACF_PRO && function_exists( 'acf_add_local_field_group' ) && function_exists( 'update_field' );
}

/**
 * Runs when every plugin is loaded, so the order of the plugins does not matter.
 */
function covk_boot(): void {
	add_action(
		'init',
		static function (): void {
			load_plugin_textdomain( 'circleone-vuokrakohteet', false, dirname( plugin_basename( COVK_FILE ) ) . '/languages' );
		},
		1
	);

	if ( ! covk_has_acf_pro() ) {
		add_action( 'init', static fn() => covk_notice( __( 'lisäosa vaatii ACF Pro -lisäosan. Lisäosa ei ole toiminnassa.', 'circleone-vuokrakohteet' ) ) );
		return;
	}

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		require_once COVK_DIR . '/includes/class-covk-cli.php';
		WP_CLI::add_command( 'vuokrakohteet', 'Covk_Cli' );
	}

	Covk_Content::register();
	Covk_Fields::register();
	Covk_Images::register();
	Covk_Sync::register();
	Covk_Admin::register();
}
add_action( 'plugins_loaded', 'covk_boot' );

function covk_activate(): void {
	delete_option( 'rewrite_rules' ); // WordPress builds them again, with the listings' addresses
}
register_activation_hook( __FILE__, 'covk_activate' );

function covk_deactivate(): void {
	wp_clear_scheduled_hook( Covk_Sync::HOOK );
	wp_clear_scheduled_hook( Covk_Sync::IMAGES_HOOK );
}
register_deactivation_hook( __FILE__, 'covk_deactivate' );
