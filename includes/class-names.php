<?php
defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for content type, taxonomy and meta names.
 * Native mode uses the plugin's own names; legacy mode keeps the names used
 * by CM Tooltip Glossary so a site coming from CM keeps its data in place.
 */
final class GW_Glossary_Names {
	public const OPTION = 'gw_glossary_mode';
	public const NATIVE = array(
		'post_type'          => 'gw_glossary',
		'tax_category'       => 'gw_glossary_cat',
		'tax_tag'            => 'gw_glossary_tag',
		'meta_synonyms'      => '_gw_glossary_synonyms',
		'meta_abbreviations' => '_gw_glossary_abbreviations',
	);
	public const LEGACY = array(
		'post_type'          => 'glossary',
		'tax_category'       => 'glossary-categories',
		'tax_tag'            => 'glossary-tags',
		'meta_synonyms'      => 'cmtt_synonyms',
		'meta_abbreviations' => 'cmtt_abbreviations',
	);

	private static ?string $mode = null;

	/** Pure: legacy only when old entries exist and no native ones do. */
	public static function detect( int $legacy_count, int $native_count ): string {
		return ( $legacy_count > 0 && 0 === $native_count ) ? 'legacy' : 'native';
	}

	public static function mode(): string {
		if ( null !== self::$mode ) {
			return self::$mode;
		}
		$stored = get_option( self::OPTION, '' );
		if ( 'native' === $stored || 'legacy' === $stored ) {
			return self::$mode = $stored;
		}
		global $wpdb;
		// Runs once (the result is stored in the option above), before the types are registered: wp_count_posts() answers nothing for unregistered types.
		$count  = static fn( string $type ): int => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$detect = self::detect( $count( self::LEGACY['post_type'] ), $count( self::NATIVE['post_type'] ) );
		update_option( self::OPTION, $detect, true );
		return self::$mode = $detect;
	}

	public static function set_mode( string $mode ): void {
		if ( 'native' !== $mode && 'legacy' !== $mode ) {
			return;
		}
		update_option( self::OPTION, $mode, true );
		self::$mode = $mode;
	}

	private static function name( string $key ): string {
		return 'legacy' === self::mode() ? self::LEGACY[ $key ] : self::NATIVE[ $key ];
	}

	public static function post_type(): string {
		return self::name( 'post_type' );
	}

	public static function tax_category(): string {
		return self::name( 'tax_category' );
	}

	public static function tax_tag(): string {
		return self::name( 'tax_tag' );
	}

	public static function meta_synonyms(): string {
		return self::name( 'meta_synonyms' );
	}

	public static function meta_abbreviations(): string {
		return self::name( 'meta_abbreviations' );
	}
}
