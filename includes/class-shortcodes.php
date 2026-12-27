<?php
defined( 'ABSPATH' ) || exit;

/**
 * Glossary index shortcodes. [gw_glossary] is the main one; [glossary],
 * [glossary_search] and [glossary_terms_amount] keep existing CM pages working
 * and are registered only on sites that come from CM Tooltip Glossary.
 */
final class GW_Glossary_Shortcodes {
	public const CACHE = 'gw_glossary_index_html';

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'gw_glossary_invalidated', static fn() => delete_transient( self::CACHE ) );
		add_filter( 'strip_shortcodes_tagnames', array( self::class, 'keep_text_in_excerpts' ) );
	}

	public static function register(): void {
		add_shortcode( 'gw_glossary', array( self::class, 'glossary' ) );
		add_shortcode( 'gw_glossary_term', array( self::class, 'term' ) );
		add_shortcode( 'gw_glossary_no_tooltips', array( self::class, 'no_tooltips' ) );
		if ( ! self::from_cm() ) {
			return;
		}
		add_shortcode(
			'glossary',
			static fn( $atts ) => self::glossary(
				array( 'category' => is_array( $atts ) ? ( $atts['cat'] ?? '' ) : '' )
			)
		);
		add_shortcode( 'glossary_search', '__return_empty_string' );
		add_shortcode( 'glossary_terms_amount', static fn() => esc_html( number_format_i18n( self::published_count() ) ) );
	}

	/** True on sites that still use CM Tooltip's names or were converted from them. */
	public static function from_cm(): bool {
		return 'legacy' === GW_Glossary_Names::mode() || is_array( get_option( GW_Glossary_Migration::OPTION ) );
	}

	/** Core's strip_shortcodes() drops an enclosing shortcode with its words; ours must keep them in excerpts. */
	public static function keep_text_in_excerpts( $tags ) {
		return is_array( $tags ) ? array_values( array_diff( $tags, array( 'gw_glossary_term', 'gw_glossary_no_tooltips' ) ) ) : $tags;
	}

	/** Removes only the tags of [gw_glossary_term] and [gw_glossary_no_tooltips], keeping the words between them. */
	public static function strip_own_tags( string $text ): string {
		return (string) preg_replace( '/\[\/?gw_glossary_(?:term|no_tooltips)\b[^\]]*\]/', '', $text );
	}

	public static function published_count(): int {
		return (int) wp_count_posts( GW_Glossary_Names::post_type() )->publish;
	}

	/** Manual tooltips work on any front-end page; never in admin, feeds or REST/JSON. */
	public static function manual_allowed(): bool {
		return ! ( is_admin() || is_feed() || wp_is_json_request() );
	}

	/**
	 * Picks the entry for [gw_glossary_term]: a published entry ID wins, then a title or synonym.
	 *
	 * @param string   $entry        The entry attribute (ID or text), may be empty.
	 * @param string   $text         The wrapped text.
	 * @param callable $published_id Given an int ID, returns the entry array or null.
	 */
	public static function resolve_entry( string $entry, string $text, GW_Glossary_Linker $linker, callable $published_id ): ?array {
		if ( '' !== $entry && ctype_digit( $entry ) ) {
			$found = $published_id( (int) $entry );
			if ( is_array( $found ) ) {
				return $found;
			}
		}
		return $linker->find( '' !== $entry ? $entry : $text );
	}

	/** [gw_glossary_term entry="…"]text[/gw_glossary_term]: one tooltip link, whatever the autolink setting. */
	public static function term( $atts, $content = null ): string {
		$atts  = shortcode_atts( array( 'entry' => '' ), is_array( $atts ) ? $atts : array(), 'gw_glossary_term' );
		$entry = sanitize_text_field( (string) $atts['entry'] );
		$text  = trim( wp_strip_all_tags( (string) $content ) );
		if ( ! self::manual_allowed() ) {
			return esc_html( $text );
		}
		$found = self::resolve_entry(
			$entry,
			$text,
			GW_Glossary_Autolink::linker(),
			static function ( int $id ): ?array {
				foreach ( GW_Glossary_Dictionary::entries() as $candidate ) {
					if ( (int) $candidate['id'] === $id ) {
						return $candidate;
					}
				}
				return null;
			}
		);
		if ( null === $found ) {
			return esc_html( $text );
		}
		GW_Glossary_Autolink::enqueue();
		return GW_Glossary_Linker::anchor_html( $found, esc_html( '' !== $text ? $text : $found['title'] ) );
	}

	/** [gw_glossary_no_tooltips]…[/gw_glossary_no_tooltips]: the linker skips everything between the markers. */
	public static function no_tooltips( $atts, $content = null ): string {
		return GW_Glossary_Linker::SKIP_OPEN . wp_kses_post( do_shortcode( (string) $content ) ) . GW_Glossary_Linker::SKIP_CLOSE;
	}

	public static function glossary( $atts ): string {
		$opts = GW_Glossary_Settings::get();
		$atts = shortcode_atts(
			array(
				'category' => '',
				'search'   => $opts['search'] ? 'yes' : 'no',
				'count'    => $opts['count'] ? 'yes' : 'no',
			),
			is_array( $atts ) ? $atts : array(),
			'gw_glossary'
		);
		$key  = md5( wp_json_encode( $atts ) . determine_locale() . GW_GLOSSARY_VERSION . ( has_filter( 'gw_glossary_index_item' ) ? 'pro' : 'free' ) . ( taxonomy_exists( GW_Glossary_Names::tax_category() ) ? 'tax' : '' ) );

		$cache = get_transient( self::CACHE );
		$cache = is_array( $cache ) ? $cache : array();
		if ( ! isset( $cache[ $key ] ) ) {
			$cache[ $key ] = self::render( $atts );
			set_transient( self::CACHE, $cache, DAY_IN_SECONDS );
		}
		self::enqueue();
		return $cache[ $key ];
	}

	private static function enqueue(): void {
		GW_Glossary_Settings::enqueue_style( 'gw-glossary-index', 'index.css' );
		wp_enqueue_script( 'gw-glossary-index', GW_GLOSSARY_URL . 'assets/index.js', array(), GW_GLOSSARY_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	private static function items( string $category ): array {
		$args = array(
			'post_type'        => GW_Glossary_Names::post_type(),
			'post_status'      => 'publish',
			'numberposts'      => -1,
		);
		// Categories are Pro: without the taxonomy, [glossary cat="…"] lists every entry.
		if ( '' !== $category && taxonomy_exists( GW_Glossary_Names::tax_category() ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => GW_Glossary_Names::tax_category(),
					'field'    => ctype_digit( $category ) ? 'term_id' : 'slug',
					'terms'    => ctype_digit( $category ) ? (int) $category : $category,
				),
			);
		}
		return array_map( array( self::class, 'item_for' ), get_posts( $args ) );
	}

	/** @return array{title:string,url:string,excerpt:string,search:string,thumb?:string} one index row; Pro adds synonyms to search and the image. */
	public static function item_for( WP_Post $post ): array {
		$title   = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$excerpt = '' !== $post->post_password ? '' : ( '' !== trim( $post->post_excerpt )
			? wp_strip_all_tags( self::strip_own_tags( $post->post_excerpt ) )
			: wp_trim_words( wp_strip_all_tags( strip_shortcodes( self::strip_own_tags( $post->post_content ) ) ), 30 ) ); // Protected entries show no text.
		$excerpt = trim( html_entity_decode( $excerpt, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$item    = array(
			'title'   => $title,
			'url'     => (string) get_permalink( $post ),
			'excerpt' => $excerpt,
			'search'  => GW_Glossary_Index::sort_key( $title . ' ' . $excerpt ),
		);
		/**
		 * One row of the A–Z index.
		 *
		 * @param array   $item array{title,url,excerpt,search}; an optional 'thumb' URL draws an image.
		 * @param WP_Post $post Glossary entry.
		 */
		$filtered = apply_filters( 'gw_glossary_index_item', $item, $post );
		return is_array( $filtered ) ? array_merge( $item, $filtered ) : $item;
	}

	private static function anchor( string $letter ): string {
		return 'gw-letter-' . ( '#' === $letter ? 'num' : strtolower( $letter ) );
	}

	private static function render( array $atts ): string {
		$groups = GW_Glossary_Index::group( self::items( (string) $atts['category'] ) );
		$total  = array_sum( array_map( 'count', $groups ) );
		$html   = '<div class="gw-glossary" data-gw-glossary>';

		if ( 'yes' === $atts['count'] ) {
			/* translators: %s: number of glossary entries */
			$html .= '<p class="gw-glossary__count">' . esc_html( sprintf( _n( '%s entry', '%s entries', $total, 'glossary-gowave' ), number_format_i18n( $total ) ) ) . '</p>';
		}
		if ( 'yes' === $atts['search'] ) {
			$id    = 'gw-glossary-search-' . substr( md5( wp_json_encode( $atts ) ), 0, 6 );
			$html .= '<div class="gw-glossary__search"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Search the glossary', 'glossary-gowave' ) . '</label>'
				. '<input type="search" id="' . esc_attr( $id ) . '" data-gw-search-input autocomplete="off" placeholder="' . esc_attr__( 'Type a word…', 'glossary-gowave' ) . '"></div>';
		}

		$letters = isset( $groups['#'] ) ? array_merge( array( '#' ), GW_Glossary_Index::LETTERS ) : GW_Glossary_Index::LETTERS;
		$html   .= '<nav class="gw-glossary__letters" aria-label="' . esc_attr__( 'Alphabetical index', 'glossary-gowave' ) . '">';
		foreach ( $letters as $letter ) {
			$html .= isset( $groups[ $letter ] )
				? '<a href="#' . esc_attr( self::anchor( $letter ) ) . '" data-gw-letter="' . esc_attr( $letter ) . '">' . esc_html( $letter ) . '</a>'
				: '<span aria-disabled="true">' . esc_html( $letter ) . '</span>';
		}
		$html .= '</nav>';

		foreach ( $groups as $letter => $items ) {
			$html .= '<section class="gw-glossary__section" id="' . esc_attr( self::anchor( $letter ) ) . '" data-gw-section="' . esc_attr( $letter ) . '"><h3>' . esc_html( $letter ) . '</h3><ul>';
			foreach ( $items as $item ) {
				$html .= GW_Glossary_Index::row_html( $item );
			}
			$html .= '</ul></section>';
		}
		$html .= '<p class="gw-glossary__empty" data-gw-empty hidden>' . esc_html__( 'No entries found', 'glossary-gowave' ) . '</p></div>';
		return $html;
	}
}
