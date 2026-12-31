<?php
/**
 * The post type of the rental listings.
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
					'add_new_item'       => __( 'Lisää uusi vuokrakohde', 'circleone-vuokrakohteet' ),
					'edit_item'          => __( 'Muokkaa vuokrakohdetta', 'circleone-vuokrakohteet' ),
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
