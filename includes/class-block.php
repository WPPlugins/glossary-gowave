<?php
defined( 'ABSPATH' ) || exit;

/**
 * The "Glossary index" block. It is dynamic: it renders through the [gw_glossary] shortcode.
 */
final class GW_Glossary_Block {
	private const SCRIPT = 'gw-glossary-block-index';
	private const STYLE  = 'gw-glossary-block-index-style';

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
	}

	public static function register(): void {
		wp_register_script(
			self::SCRIPT,
			GW_GLOSSARY_URL . 'assets/block-index.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			GW_GLOSSARY_VERSION,
			true
		);
		// The editor canvas is an iframe: it needs the index stylesheet and the colour variables too.
		wp_register_style( self::STYLE, GW_GLOSSARY_URL . 'assets/index.css', array(), GW_GLOSSARY_VERSION );
		wp_add_inline_style( self::STYLE, GW_Glossary_Settings::css_vars( GW_Glossary_Settings::get() ) );
		wp_set_script_translations( self::SCRIPT, 'glossary-gowave', GW_GLOSSARY_DIR . 'languages' );
		register_block_type( GW_GLOSSARY_DIR . 'blocks/index', array( 'render_callback' => array( self::class, 'render' ) ) );
	}

	/** Categories for the editor. Added late: the taxonomy (Pro) exists by then. */
	public static function editor_data(): void {
		wp_add_inline_script(
			self::SCRIPT,
			'window.gwGlossaryBlock = ' . wp_json_encode( array( 'categories' => self::categories() ) ) . ';',
			'before'
		);
	}

	/** Keeps only valid, non-empty values; the rest follows the Appearance settings. */
	public static function shortcode_atts( array $attributes ): array {
		$atts = array();
		foreach ( array( 'search', 'count' ) as $key ) {
			$value = isset( $attributes[ $key ] ) && is_string( $attributes[ $key ] ) ? $attributes[ $key ] : '';
			if ( 'yes' === $value || 'no' === $value ) {
				$atts[ $key ] = $value;
			}
		}
		$category = isset( $attributes['category'] ) && is_string( $attributes['category'] ) ? sanitize_title( $attributes['category'] ) : '';
		if ( '' !== $category ) {
			$atts['category'] = $category;
		}
		return $atts;
	}

	public static function render( $attributes = array() ): string {
		return GW_Glossary_Shortcodes::glossary( self::shortcode_atts( is_array( $attributes ) ? $attributes : array() ) );
	}

	/**
	 * Categories (Pro). Empty when the taxonomy does not exist.
	 *
	 * @return list<array{slug:string,name:string}>
	 */
	public static function categories(): array {
		$taxonomy = GW_Glossary_Names::tax_category();
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$list = array();
		foreach ( $terms as $term ) {
			$list[] = array(
				'slug' => (string) $term->slug,
				'name' => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
			);
		}
		return $list;
	}
}
