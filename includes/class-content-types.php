<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers the glossary content type with the same names, slugs and REST
 * routes used by CM Tooltip Glossary, so existing entries, URLs and SEO
 * metadata keep working unchanged. Categories and tags are Pro: they are
 * registered by the Pro code on the gw_glossary_register_pro action.
 */
final class GW_Glossary_Content_Types {
	/** @return array{entry:string,category:string,tag:string} Address bases; legacy mode keeps CM's. */
	public static function bases(): array {
		$bases = array( 'entry' => 'glossary', 'category' => 'glossary-categories', 'tag' => 'glossary-tags' );
		if ( 'legacy' !== GW_Glossary_Names::mode() && class_exists( 'GW_Glossary_Settings' ) ) {
			$opts  = GW_Glossary_Settings::get();
			$bases = array(
				'entry'    => (string) ( $opts['base_entry'] ?? $bases['entry'] ),
				'category' => (string) ( $opts['base_category'] ?? $bases['category'] ),
				'tag'      => (string) ( $opts['base_tag'] ?? $bases['tag'] ),
			);
		}
		return $bases;
	}

	public static function register(): void {
		$legacy    = 'legacy' === GW_Glossary_Names::mode();
		$post_type = GW_Glossary_Names::post_type();
		$bases     = self::bases();
		register_post_type(
			$post_type,
			array(
				'labels'          => array(
					'name'          => __( 'Glossary', 'glossary-gowave' ),
					'singular_name' => __( 'Glossary entry', 'glossary-gowave' ),
					'add_new_item'  => __( 'Add new entry', 'glossary-gowave' ),
					'edit_item'     => __( 'Edit entry', 'glossary-gowave' ),
					'new_item'      => __( 'New entry', 'glossary-gowave' ),
					'view_item'     => __( 'View entry', 'glossary-gowave' ),
					'search_items'  => __( 'Search entries', 'glossary-gowave' ),
					'not_found'     => __( 'No entries found', 'glossary-gowave' ),
					'all_items'     => __( 'All entries', 'glossary-gowave' ),
					'menu_name'     => __( 'Glossary', 'glossary-gowave' ),
				),
				'public'          => true,
				'show_in_rest'    => true,
				'rest_base'       => $legacy ? 'glossary' : 'gw-glossary',
				'has_archive'     => false,
				'hierarchical'    => false,
				'query_var'       => $legacy ? 'glossary' : 'gw_glossary',
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'menu_icon'       => 'dashicons-book-alt',
				'rewrite'         => array( 'slug' => $bases['entry'], 'with_front' => false, 'feeds' => false, 'pages' => true ),
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions', 'page-attributes', 'custom-fields' ),
			)
		);

		/**
		 * Pro registers categories and tags here, right after the content type.
		 *
		 * @param string $post_type Glossary content type name.
		 * @param array  $bases     Address bases: entry, category, tag.
		 */
		do_action( 'gw_glossary_register_pro', $post_type, $bases );
	}

	public static function activate(): void {
		self::register();
		flush_rewrite_rules();
	}
}
