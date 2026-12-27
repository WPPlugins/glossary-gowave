<?php
defined( 'ABSPATH' ) || exit;

/**
 * Builds the linker dictionary from published glossary entries and caches it
 * in an option. The cache is dropped whenever an entry or its synonyms change.
 */
final class GW_Glossary_Dictionary {
	public const OPTION   = 'gw_glossary_dictionary';
	private const TIP_LEN = 200;
	/** Bump when the entry shape changes, so an old cache is rebuilt. */
	private const SCHEMA = 3;

	public static function entries(): array {
		$cached = get_option( self::OPTION );
		$variant = self::variant();
		if ( is_array( $cached ) && self::SCHEMA === ( $cached['schema'] ?? null ) && $variant === ( $cached['variant'] ?? null ) && is_array( $cached['entries'] ?? null ) ) {
			return $cached['entries'];
		}
		$entries = array();
		$posts   = get_posts(
			array(
				'post_type'        => GW_Glossary_Names::post_type(),
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
			)
		);
		foreach ( $posts as $post ) {
			$phrases   = self::phrases_for( $post );
			$entries[] = array(
				'id'      => $post->ID,
				'title'   => $phrases[0]['text'],
				'url'     => get_permalink( $post ),
				'tip'     => self::tip_for( $post ),
				/**
				 * Small image shown beside the tooltip title (URL, or '' for none). Pro fills it.
				 *
				 * @param string  $thumb URL, empty by default.
				 * @param WP_Post $post  Glossary entry.
				 */
				'thumb'   => (string) apply_filters( 'gw_glossary_entry_thumb', '', $post ),
				'phrases' => $phrases,
			);
		}
		update_option( self::OPTION, array( 'schema' => self::SCHEMA, 'variant' => $variant, 'entries' => $entries ), false );
		return $entries;
	}

	/** Free and Pro build different dictionaries: a cache built by one is stale for the other. */
	private static function variant(): string {
		return has_filter( 'gw_glossary_phrases' ) ? 'pro' : 'free';
	}

	/** @return list<array{text:string,is_title:bool}> the title first; Pro adds synonyms through the filter. */
	public static function phrases_for( WP_Post $post ): array {
		$phrases = array( array( 'text' => html_entity_decode( $post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'is_title' => true ) );
		/**
		 * Phrases that link to this entry. The first one must stay the title.
		 *
		 * @param array   $phrases list of array{text:string,is_title:bool}.
		 * @param WP_Post $post    Glossary entry.
		 */
		$filtered = apply_filters( 'gw_glossary_phrases', $phrases, $post );
		return is_array( $filtered ) && $filtered ? array_values( $filtered ) : $phrases;
	}

	public static function tip_for( WP_Post $post ): string {
		// Protected entries: the dictionary is shared by every visitor, so never copy their text.
		if ( '' !== $post->post_password ) {
			return '';
		}
		$source = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		$text   = html_entity_decode( wp_strip_all_tags( strip_shortcodes( GW_Glossary_Shortcodes::strip_own_tags( $source ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text   = trim( preg_replace( '/\s+/u', ' ', $text ) );
		if ( mb_strlen( $text ) <= self::TIP_LEN ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, self::TIP_LEN );
		$space = mb_strrpos( $cut, ' ' );
		return rtrim( false !== $space ? mb_substr( $cut, 0, $space ) : $cut, " ,.;:" ) . '…';
	}

	private static bool $pending = false;

	/**
	 * Drops the dictionary now and schedules one "invalidated" signal (index cache,
	 * W3TC page cache) for the end of the request, however many changes it made.
	 */
	public static function invalidate(): void {
		delete_option( self::OPTION );
		if ( ! self::$pending ) {
			self::$pending = true;
			add_action( 'shutdown', array( self::class, 'flush_pending' ) );
		}
	}

	public static function flush_pending(): void {
		if ( ! self::$pending ) {
			return;
		}
		self::$pending = false;
		do_action( 'gw_glossary_invalidated' );
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
	}

	/** Only published entries are visible on the site; drafts and pending ones never touch the caches. */
	private static function is_public_entry( $post_id ): bool {
		return GW_Glossary_Names::post_type() === get_post_type( $post_id ) && 'publish' === get_post_status( $post_id );
	}

	public static function register_hooks(): void {
		add_action(
			'save_post_' . GW_Glossary_Names::post_type(),
			static function ( $post_id ) {
				if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) && self::is_public_entry( $post_id ) ) {
					self::invalidate();
				}
			}
		);
		add_action(
			'transition_post_status',
			static function ( $new, $old, $post ) {
				if ( $new !== $old && GW_Glossary_Names::post_type() === $post->post_type && ( 'publish' === $new || 'publish' === $old ) ) {
					self::invalidate();
				}
			},
			10,
			3
		);
		add_action( 'before_delete_post', static fn( $id ) => self::is_public_entry( $id ) ? self::invalidate() : null );
		// Category names and slugs appear in the index and in [glossary cat="…"].
		foreach ( array( 'created_', 'edited_', 'delete_' ) as $prefix ) {
			add_action( $prefix . GW_Glossary_Names::tax_category(), array( self::class, 'invalidate' ) );
		}
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action(
				$hook,
				static function ( $meta_id, $object_id, $meta_key ) {
					if ( in_array( $meta_key, array( GW_Glossary_Names::meta_synonyms(), GW_Glossary_Names::meta_abbreviations(), '_thumbnail_id' ), true ) && self::is_public_entry( $object_id ) ) {
						self::invalidate();
					}
				},
				10,
				3
			);
		}
	}
}
