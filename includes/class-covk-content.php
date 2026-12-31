<?php
/**
 * The post type of the rental listings, read-only for people: Kivi is where a
 * listing is made, changed and removed.
 *
 * @package CircleOneVuokrakohteet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Covk_Content {

	public const LISTING = 'vuokrakohde';

	public static function register(): void {
		// After a theme or another plugin that has the post type already: theirs is kept.
		add_action( 'init', array( self::class, 'register_post_type' ), 20 );

		// Whoever registers the post type. The sync itself does not ask for capabilities.
		add_filter( 'register_' . self::LISTING . '_post_type_args', array( self::class, 'forbid_creating' ) );
		add_filter( 'map_meta_cap', array( self::class, 'forbid_changing' ), 10, 4 );
		add_filter( 'bulk_actions-edit-' . self::LISTING, '__return_empty_array' );
	}

	public static function forbid_creating( array $args ): array {
		$args['capabilities'] = array( 'create_posts' => 'do_not_allow' ) + (array) ( $args['capabilities'] ?? array() );
		return $args;
	}

	/** Nobody edits or deletes a listing: not in the admin, not through REST. */
	public static function forbid_changing( array $caps, string $cap, int $user_id, array $args ): array {
		$is_change = in_array( $cap, array( 'edit_post', 'edit_page', 'delete_post', 'delete_page' ), true );
		return $is_change && isset( $args[0] ) && self::LISTING === get_post_type( $args[0] ) ? array( 'do_not_allow' ) : $caps;
	}

	public static function register_post_type(): void {
		if ( post_type_exists( self::LISTING ) ) {
			return;
		}
		register_post_type(
			self::LISTING,
			array(
				'labels'          => array(
					'name'               => __( 'Vuokrakohteet', 'circleone-vuokrakohteet' ),
					'singular_name'      => __( 'Vuokrakohde', 'circleone-vuokrakohteet' ),
					'all_items'          => __( 'Kaikki vuokrakohteet', 'circleone-vuokrakohteet' ),
					'view_item'          => __( 'Näytä vuokrakohde', 'circleone-vuokrakohteet' ),
					'search_items'       => __( 'Hae vuokrakohteista', 'circleone-vuokrakohteet' ),
					'not_found'          => __( 'Vuokrakohteita ei löytynyt', 'circleone-vuokrakohteet' ),
					'not_found_in_trash' => __( 'Roskakorissa ei ole vuokrakohteita', 'circleone-vuokrakohteet' ),
				),
				'supports'        => array( 'title', 'editor', 'thumbnail' ),
				'hierarchical'    => true,
				'public'          => true,
				'show_in_rest'    => true,
				'rest_base'       => 'vuokrakohteet',
				'menu_position'   => 20,
				'menu_icon'       => 'dashicons-building',
				'has_archive'     => false,
				'rewrite'         => array(
					'slug'       => 'vuokrakohde',
					'with_front' => false,
					'pages'      => false,
					'feeds'      => false,
				),
				'capability_type' => 'page',
			)
		);
	}
}
