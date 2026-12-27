<?php
defined( 'ABSPATH' ) || exit;

/**
 * What the free plugin does where Pro features are missing: category and tag
 * addresses lead to the glossary index instead of a 404 (or the home page),
 * and the entry editor shows one line about Pro.
 */
final class GW_Glossary_Free_Fallbacks {
	public static function register_hooks(): void {
		add_filter( 'option_rewrite_rules', array( self::class, 'strip_taxonomy_rules' ) );
		add_action( 'template_redirect', array( self::class, 'redirect_taxonomy_address' ), 1 );
		add_action( 'edit_form_after_title', array( self::class, 'upsell_classic' ) );
		add_action( 'add_meta_boxes_' . GW_Glossary_Names::post_type(), array( self::class, 'upsell_box' ) );
	}

	/** Pure: whether a rewrite target sets this query var. */
	public static function query_uses( string $query, string $var ): bool {
		return 1 === preg_match( '/[?&]' . preg_quote( $var, '/' ) . '=/', $query );
	}

	/** Pure: whether a request path is a base or sits below one. */
	public static function path_under( string $path, array $bases ): bool {
		$path = trim( $path, '/' );
		foreach ( $bases as $base ) {
			$base = trim( (string) $base, '/' );
			if ( '' !== $base && ( $path === $base || 0 === strpos( $path, $base . '/' ) ) ) {
				return true;
			}
		}
		return false;
	}

	private static function pro_running(): bool {
		return (bool) did_action( 'gw_glossary_pro_loaded' );
	}

	/**
	 * Rules saved while Pro ran still map category and tag addresses to their
	 * query vars; without the taxonomy WordPress would ignore the var and show
	 * the home page. Hidden at read time, so nothing is written to the database.
	 */
	public static function strip_taxonomy_rules( $rules ) {
		if ( ! is_array( $rules ) || self::pro_running() ) {
			return $rules;
		}
		$vars = array();
		foreach ( array( GW_Glossary_Names::tax_category(), GW_Glossary_Names::tax_tag() ) as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				$vars[] = $tax;
			}
		}
		foreach ( $rules as $match => $query ) {
			foreach ( $vars as $var ) {
				if ( self::query_uses( (string) $query, $var ) ) {
					unset( $rules[ $match ] );
					break;
				}
			}
		}
		return $rules;
	}

	/** A 404 under the category or tag base, with that taxonomy missing, goes to the glossary index. */
	public static function redirect_taxonomy_address(): void {
		if ( ! is_404() ) {
			return;
		}
		$bases = GW_Glossary_Content_Types::bases();
		$under = array();
		if ( ! taxonomy_exists( GW_Glossary_Names::tax_category() ) ) {
			$under[] = $bases['category'];
		}
		if ( ! taxonomy_exists( GW_Glossary_Names::tax_tag() ) ) {
			$under[] = $bases['tag'];
		}
		global $wp;
		if ( ! $under || ! isset( $wp->request ) || ! self::path_under( (string) $wp->request, $under ) ) {
			return;
		}
		$id  = GW_Glossary_Onboarding::index_page_id();
		$url = $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : home_url( '/' );
		wp_safe_redirect( $url, 302 ); // Temporary: the addresses come back if the site upgrades to Pro.
		exit;
	}

	/** The one upsell line; empty in Pro or without an upgrade URL. */
	public static function upsell_html(): string {
		if ( self::pro_running() ) {
			return '';
		}
		$url = gw_glossary_upgrade_url();
		if ( '' === $url ) {
			return '';
		}
		return '<p class="description gw-glossary-upsell">'
			. esc_html__( 'Synonyms, abbreviations, categories and tags come with Go Wave Glossary Pro.', 'glossary-gowave' )
			. ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Upgrade', 'glossary-gowave' ) . '</a></p>';
	}

	/** Classic editor: the line right under the title. */
	public static function upsell_classic( $post ): void {
		if ( $post instanceof WP_Post && GW_Glossary_Names::post_type() === $post->post_type && ! use_block_editor_for_post( $post ) ) {
			echo wp_kses_post( self::upsell_html() );
		}
	}

	/** Block editor has no slot under the title: the same line in a small box at the top of the sidebar. */
	public static function upsell_box( $post ): void {
		if ( ! $post instanceof WP_Post || ! use_block_editor_for_post( $post ) || '' === self::upsell_html() ) {
			return;
		}
		add_meta_box(
			'gw-glossary-pro',
			__( 'Go Wave Glossary Pro', 'glossary-gowave' ),
			static function () {
				echo wp_kses_post( self::upsell_html() );
			},
			GW_Glossary_Names::post_type(),
			'side',
			'high'
		);
	}
}
