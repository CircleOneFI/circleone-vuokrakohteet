<?php
/**
 * In-memory stand-ins for WordPress and ACF Pro, so the plugin's own code runs
 * unchanged without installing anything. Only what the plugin calls is here.
 * Uploaded files are real files in a temporary folder.
 */

declare(strict_types=1);

define( 'ABSPATH', '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DB_NAME', 'testi' );
define( 'ACF_PRO', true );
define( 'COVK_TESTS', true );

/* ------------------------------------------------------------ test runner */

$GLOBALS['covk_tests'] = array(
	'passed' => 0,
	'failed' => 0,
);

function test( string $name, callable $body ): void {
	wp_reset_world();
	try {
		$body();
		++$GLOBALS['covk_tests']['passed'];
		echo "  ok   $name\n";
	} catch ( Throwable $e ) {
		++$GLOBALS['covk_tests']['failed'];
		echo "  FAIL $name\n       " . $e->getMessage() . "\n       " . basename( $e->getFile() ) . ':' . $e->getLine() . "\n";
	}
}
function assert_same( $expected, $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( ( $what ? "$what: " : '' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}
function assert_true( $value, string $what = '' ): void {
	assert_same( true, $value, $what );
}
function assert_contains( string $needle, string $haystack, string $what = '' ): void {
	assert_true( str_contains( $haystack, $needle ), ( $what ? "$what: " : '' ) . "\"$needle\" not found in \"$haystack\"" );
}
function assert_lacks( string $needle, string $haystack, string $what = '' ): void {
	assert_true( ! str_contains( $haystack, $needle ), ( $what ? "$what: " : '' ) . "\"$needle\" found" );
}

/* ------------------------------------------------------------ test world */

$GLOBALS['covk_test_dir'] = sys_get_temp_dir() . '/covk-tests-' . getmypid();
register_shutdown_function( static fn() => wpt_empty_dir( $GLOBALS['covk_test_dir'], true ) );

function wpt_empty_dir( string $dir, bool $remove = false ): void {
	if ( is_dir( $dir ) ) {
		chmod( $dir, 0755 );
		array_map( 'unlink', glob( $dir . '/*' ) );
		if ( $remove ) {
			unlink( $dir . '/.log' );
			rmdir( $dir );
		}
	}
}

/** An empty site with the plugin active, and a Kivi that does not answer. */
function wp_reset_world(): void {
	$dir = $GLOBALS['covk_test_dir'];
	wpt_empty_dir( $dir );
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir );
	}
	file_put_contents( $dir . '/.log', '' );
	ini_set( 'error_log', $dir . '/.log' );
	$GLOBALS['wpt']            = array(
		'options'    => array(),
		'posts'      => array(),
		'meta'       => array(),
		'next_id'    => 1,
		'filters'    => array(),
		'post_types' => array(),
		'acf'        => array(),
		'cron'       => array(),
		'can'        => true,
		'locked'     => false,
		'disk_space' => PHP_INT_MAX, // how many files still fit
		'dies_on'    => '',
		'languages'  => 1,
		'redirect'   => '',
		'deleted'    => array(),
	);
	$GLOBALS['covk_test_http'] = array(); // address => ['code' => int, 'body' => string]
	$GLOBALS['covk_requests']  = array();
	$_GET                      = array();
	$_POST                     = array();
	if ( function_exists( 'covk_boot' ) ) {
		covk_boot();
		do_action( 'init' );
		do_action( 'acf/include_fields', 5 ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- ACF's name
	}
}

/** Lines the plugin wrote to the error log. */
function log_lines(): array {
	return array_values( array_filter( explode( "\n", (string) file_get_contents( $GLOBALS['covk_test_dir'] . '/.log' ) ) ) );
}

/** Uploaded files, without the resized ones being told apart. */
function files(): array {
	return array_map( 'basename', glob( $GLOBALS['covk_test_dir'] . '/*' ) );
}

/** What an administrator sees on the next page. */
function admin_notices(): string {
	unset( $GLOBALS['wpt']['filters']['admin_notices'] );
	do_action( 'admin_init' );
	ob_start();
	do_action( 'admin_notices' );
	return (string) ob_get_clean();
}

/* ------------------------------------------------------------ small functions */

function __( $text, $domain = 'default' ) {
	return $text;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false );
}
function esc_attr( $text ) {
	return esc_html( $text );
}
function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}
/** Like WordPress: drops characters an address cannot have, and an address of another protocol. */
function esc_url( $url, $protocols = array( 'http', 'https' ) ) {
	$url = str_replace( array( '"', '<', '>', ' ', '&', "'" ), array( '', '', '', '%20', '&#038;', '&#039;' ), $url );
	return in_array( parse_url( $url, PHP_URL_SCHEME ), $protocols, true ) ? $url : '';
}
function admin_url( $path = '' ) {
	return 'http://example.test/wp-admin/' . $path;
}
function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}
function load_plugin_textdomain( $domain, $deprecated = false, $path = false ) {
	return true;
}
function get_bloginfo( $show = '' ) {
	return '7.2';
}
function is_wp_version_compatible( $required ) {
	return version_compare( get_bloginfo( 'version' ), $required, '>=' );
}
function is_php_version_compatible( $required ) {
	return version_compare( PHP_VERSION, $required, '>=' );
}
function register_activation_hook( $file, $callback ) {
}
function register_deactivation_hook( $file, $callback ) {
}
function wp_slash( $value ) {
	return is_array( $value ) ? array_map( 'wp_slash', $value ) : ( is_string( $value ) ? addslashes( $value ) : $value );
}
function wp_unslash( $value ) {
	return is_array( $value ) ? array_map( 'wp_unslash', $value ) : ( is_string( $value ) ? stripslashes( $value ) : $value );
}
function wp_strip_all_tags( $text ) {
	return trim( strip_tags( $text ) );
}
/** Like WordPress, keeps comments: blocks are written as them. */
function wp_kses_post( $text ) {
	$text = str_replace( array( '<!--', '-->' ), array( '{{', '}}' ), $text );
	return str_replace( array( '{{', '}}' ), array( '<!--', '-->' ), strip_tags( $text, array( 'p', 'a', 'strong', 'em', 'br' ) ) );
}
function sanitize_key( $key ) {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function size_format( $bytes ) {
	return round( $bytes / 1e9 ) . ' GB';
}
function wp_date( $format, $timestamp = null ) {
	return gmdate( $format, $timestamp );
}
function wpautop( $text ) {
	return '<p>' . $text . '</p>';
}

/* ------------------------------------------------------------ hooks, options, cron */

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['wpt']['filters'][ $hook ][ $priority ][] = array( $callback, $args );
	ksort( $GLOBALS['wpt']['filters'][ $hook ] );
	return true;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}
function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['wpt']['filters'][ $hook ] ?? array() as $callbacks ) {
		foreach ( $callbacks as list( $callback, $accepted ) ) {
			$value = $callback( ...array_slice( array( $value, ...$args ), 0, $accepted ) );
		}
	}
	return $value;
}
function do_action( $hook, ...$args ) {
	foreach ( $GLOBALS['wpt']['filters'][ $hook ] ?? array() as $callbacks ) {
		foreach ( $callbacks as list( $callback, $accepted ) ) {
			$callback( ...array_slice( $args, 0, $accepted ) );
		}
	}
}
function get_option( $key, $default_value = false ) {
	return $GLOBALS['wpt']['options'][ $key ] ?? $default_value;
}
function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['wpt']['options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) {
	unset( $GLOBALS['wpt']['options'][ $key ] );
	return true;
}
function get_site_transient( $key ) {
	return get_option( '_site_transient_' . $key );
}
function set_site_transient( $key, $value, $ttl = 0 ) {
	return update_option( '_site_transient_' . $key, $value );
}
function delete_site_transient( $key ) {
	return delete_option( '_site_transient_' . $key );
}
function wp_next_scheduled( $hook ) {
	return $GLOBALS['wpt']['cron'][ $hook ] ?? false;
}
function wp_schedule_event( $time, $recurrence, $hook ) {
	$GLOBALS['wpt']['cron'][ $hook ] = $time;
	return true;
}
function wp_schedule_single_event( $time, $hook ) {
	return wp_schedule_event( $time, '', $hook );
}
function wp_clear_scheduled_hook( $hook ) {
	unset( $GLOBALS['wpt']['cron'][ $hook ] );
	return 1;
}

/* ------------------------------------------------------------ posts */

final class WP_Post {
	public int $ID                = 0; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- WordPress's name
	public string $post_type      = 'post';
	public string $post_status    = 'draft';
	public string $post_title     = '';
	public string $post_name      = '';
	public string $post_content   = '';
	public string $post_mime_type = '';
	public int $post_author       = 0;
	public int $post_parent       = 0;
	public int $menu_order        = 0;
}
function register_post_type( $post_type, $args = array() ) {
	$GLOBALS['wpt']['post_types'][ $post_type ] = apply_filters( "register_{$post_type}_post_type_args", $args, $post_type );
}
function post_type_exists( $post_type ) {
	return isset( $GLOBALS['wpt']['post_types'][ $post_type ] );
}
function get_post( $post = null ) {
	return $GLOBALS['wpt']['posts'][ (int) $post ] ?? null;
}
function get_post_type( $post = null ) {
	return get_post( $post )->post_type ?? false;
}
function get_the_title( $post = 0 ) {
	return get_post( $post )->post_title;
}
function get_permalink( $id ) {
	return 'http://example.test/vuokrakohde/' . $id . '/';
}
function wp_insert_post( array $args, $wp_error = false ) {
	$args = wp_unslash( $args );
	$id   = $GLOBALS['wpt']['next_id']++;
	$post = new WP_Post();
	$meta = $args['meta_input'] ?? array();
	unset( $args['meta_input'] );
	$post->ID        = $id;
	$post->post_name = 'osoite-' . $id;
	foreach ( $args as $key => $value ) {
		$post->$key = $value;
	}
	$GLOBALS['wpt']['posts'][ $id ] = $post;
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
	return $id;
}
function wp_update_post( array $args ) {
	foreach ( wp_unslash( $args ) as $key => $value ) {
		$GLOBALS['wpt']['posts'][ $args['ID'] ]->$key = $value;
	}
	return $args['ID'];
}
function wp_delete_post( $id, $force = false ) {
	do_action( 'before_delete_post', $id, get_post( $id ) );
	foreach ( $GLOBALS['wpt']['posts'] as $post ) {
		if ( $post->post_parent === $id ) {
			$post->post_parent = 0;
		}
	}
	unset( $GLOBALS['wpt']['posts'][ $id ], $GLOBALS['wpt']['meta'][ $id ] );
	return true;
}
function get_posts( $args = array() ) {
	$found = array_filter(
		$GLOBALS['wpt']['posts'],
		static fn( $post ) => $post->post_type === $args['post_type']
			&& ( 'any' === $args['post_status'] || in_array( $post->post_status, $args['post_status'], true ) )
			&& ( ! isset( $args['post_parent'] ) || $post->post_parent === $args['post_parent'] )
			&& ( ! isset( $args['post_mime_type'] ) || str_starts_with( $post->post_mime_type, $args['post_mime_type'] . '/' ) )
	);
	usort( $found, static fn( $a, $b ) => is_array( $args['orderby'] ) ? array( $a->menu_order, $a->ID ) <=> array( $b->menu_order, $b->ID ) : $b->ID <=> $a->ID );
	return array_map( static fn( $post ) => $post->ID, $found );
}
function get_post_meta( $id, $key, $single = false ) {
	return $GLOBALS['wpt']['meta'][ $id ][ $key ] ?? '';
}
function update_post_meta( $id, $key, $value ) {
	$value                                 = wp_unslash( $value );
	$GLOBALS['wpt']['meta'][ $id ][ $key ] = is_int( $value ) ? (string) $value : $value;
	return true;
}
function delete_post_meta( $id, $key ) {
	unset( $GLOBALS['wpt']['meta'][ $id ][ $key ] );
	return true;
}
function get_post_thumbnail_id( $id ) {
	return (int) get_post_meta( $id, '_thumbnail_id', true );
}
function set_post_thumbnail( $id, $image ) {
	return update_post_meta( $id, '_thumbnail_id', $image );
}

/* ------------------------------------------------------------ files */

function wp_upload_dir( $time = null, $create = true ) {
	return array(
		'path'  => $GLOBALS['covk_test_dir'],
		'error' => false,
	);
}
function wp_is_writable( $path ) {
	return is_writable( $path );
}
/** Like WordPress, which does not notice a write cut short by a full disk. */
function wp_upload_bits( $name, $deprecated, $bits ) {
	$file = $GLOBALS['covk_test_dir'] . '/' . $name;
	if ( ! is_writable( $GLOBALS['covk_test_dir'] ) ) {
		@fopen( $file, 'wb' ); // like WordPress: the reason is silenced
		return array( 'error' => 'Could not write file ' . $file );
	}
	file_put_contents( $file, $GLOBALS['wpt']['disk_space']-- > 0 ? $bits : '' );
	return array(
		'file'  => $file,
		'type'  => 'image/' . pathinfo( $name, PATHINFO_EXTENSION ),
		'error' => false,
	);
}
function wp_insert_attachment( $args, $file = false, $parent_id = 0, $wp_error = false ) {
	$id = wp_insert_post(
		array(
			'post_type'   => 'attachment',
			'post_parent' => $parent_id,
		) + $args
	);
	update_post_meta( $id, '_wp_attached_file', basename( $file ) );
	for ( $i = 1; $i < $GLOBALS['wpt']['languages']; $i++ ) { // Polylang: a copy for each language, without a parent
		$copy = wp_insert_post( array( 'post_type' => 'attachment' ) + $args );
		update_post_meta( $copy, '_wp_attached_file', basename( $file ) );
	}
	return $id;
}
function get_attached_file( $id, $unfiltered = false ) {
	return $GLOBALS['covk_test_dir'] . '/' . get_post_meta( $id, '_wp_attached_file', true );
}
/** A smaller size next to the original, as WordPress makes. */
function wp_generate_attachment_metadata( $id, $file ) {
	if ( '' !== $GLOBALS['wpt']['dies_on'] && str_contains( $file, $GLOBALS['wpt']['dies_on'] ) ) {
		throw new Error( 'Allowed memory size exhausted' );
	}
	copy( $file, $file . '-150x150' );
	return array();
}
function wp_update_attachment_metadata( $id, $data ) {
	return true;
}
function wp_delete_attachment( $id, $force = false ) {
	if ( ! get_post( $id ) ) {
		return false;
	}
	$file   = get_attached_file( $id );
	$shared = count( array_keys( array_column( $GLOBALS['wpt']['meta'], '_wp_attached_file' ), basename( $file ), true ) ) > 1;
	foreach ( array( $file, $file . '-150x150' ) as $path ) {
		if ( ! $shared && is_file( $path ) ) { // Polylang keeps a file that another language has
			unlink( $path );
		}
	}
	$GLOBALS['wpt']['deleted'][] = $id;
	return wp_delete_post( $id, true );
}
function wp_delete_file( $file ) {
	unlink( $file );
}

/* ------------------------------------------------------------ $wpdb: the lock and the pictures without a listing */

final class Wpt_Wpdb {
	public string $prefix   = 'wp_';
	public string $posts    = 'wp_posts';
	public string $postmeta = 'wp_postmeta';
	public function esc_like( $text ) {
		return addcslashes( $text, '_%\\' );
	}
	public function prepare( $query, ...$args ) {
		return array( $query, $args );
	}
	public function get_var( $sql ) {
		return str_contains( $sql[0], 'GET_LOCK' ) && $GLOBALS['wpt']['locked'] ? '0' : '1';
	}
	/** Pictures that share a file. */
	public function get_col( $sql ) {
		return array_keys( array_filter( $GLOBALS['wpt']['meta'], static fn( $meta ) => ( $meta['_wp_attached_file'] ?? '' ) === $sql[1][0] ) );
	}
	/** Every picture of the sync, with its parent and whether it is a featured picture. The query itself is tried on a real site. */
	public function get_results( $sql ) {
		$used = array_merge( array_column( $GLOBALS['wpt']['meta'], '_thumbnail_id' ), array_column( $GLOBALS['wpt']['meta'], 'kansikuva_kuva' ) );
		$rows = array();
		foreach ( $GLOBALS['wpt']['posts'] as $id => $post ) {
			$file = get_post_meta( $id, '_wp_attached_file' );
			if ( str_starts_with( $file, 'kivikohde_' ) ) {
				$rows[] = (object) array(
					'id'     => (string) $id,
					'file'   => $file,
					'parent' => get_post( $post->post_parent ) ? (string) $post->post_parent : null,
					'used'   => in_array( (string) $id, $used, true ) ? '1' : null,
				);
			}
		}
		return $rows;
	}
}
$GLOBALS['wpdb'] = new Wpt_Wpdb();

/* ------------------------------------------------------------ ACF */

function acf_get_field_group( $key ) {
	return $GLOBALS['wpt']['acf'][ $key ] ?? false;
}
function acf_add_local_field_group( $group ) {
	$GLOBALS['wpt']['acf'][ $group['key'] ] = $group;
	return true;
}
/** By key or name, as ACF does. */
function update_field( $selector, $value, $post_id ) {
	foreach ( $GLOBALS['wpt']['acf'] as $group ) {
		foreach ( $group['fields'] as $field ) {
			if ( $field['key'] === $selector ) {
				$selector = $field['name'];
			}
		}
	}
	assert_lacks( 'field_', $selector, 'unknown field' );
	return update_post_meta( $post_id, $selector, $value );
}
function get_field( $name, $post_id ) {
	return apply_filters( 'acf/load_value/name=' . $name, get_post_meta( $post_id, $name ), $post_id, array() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName -- ACF's name
}

/* ------------------------------------------------------------ admin */

function current_user_can( $capability ) {
	return $GLOBALS['wpt']['can'];
}
function check_admin_referer( $action ) {
	if ( ( $_POST['_wpnonce'] ?? '' ) !== $action ) {
		throw new RuntimeException( 'nonce' );
	}
}
function wp_nonce_field( $action ) {
}
function submit_button( $text, $type ) {
	echo '<button>' . esc_html( $text ) . '</button>';
}
function wp_die( $message, $title = '', $args = array() ) {
	throw new RuntimeException( 'wp_die' );
}
function wp_safe_redirect( $url ) {
	$GLOBALS['wpt']['redirect'] = $url;
}
function add_submenu_page( ...$args ) {
}

/* ------------------------------------------------------------ HTTP */

final class WP_Error {
	public function __construct( private string $code = '', private string $message = '' ) {
	}
	public function get_error_message(): string {
		return $this->message;
	}
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function get_file_data( $file, $headers ) {
	return array( 'tested' => '' );
}
function wp_remote_get( $url, $args = array() ) {
	$GLOBALS['covk_requests'][] = array( $url, $args );
	return $GLOBALS['covk_test_http'][ $url ] ?? new WP_Error( 'http_request_failed' );
}
function wp_safe_remote_get( $url, $args = array() ) {
	return wp_remote_get( $url, $args );
}
function wp_remote_retrieve_response_code( $response ) {
	return $response['code'];
}
function wp_remote_retrieve_body( $response ) {
	return $response['body'];
}
function wp_remote_retrieve_header( $response, $header ) {
	return $response['headers'][ $header ] ?? '';
}
final class WP_Http {
	public static function make_absolute_url( $maybe_relative, $url ) {
		return str_starts_with( $maybe_relative, '/' ) ? 'https://' . parse_url( $url, PHP_URL_HOST ) . $maybe_relative : $maybe_relative;
	}
}
function download_url( $url, $timeout = 300 ) {
	$response = wp_remote_get( $url );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$file = (string) tempnam( sys_get_temp_dir(), 'covk' );
	file_put_contents( $file, $response['body'] );
	return $file;
}

require dirname( __DIR__ ) . '/circleone-vuokrakohteet.php';
