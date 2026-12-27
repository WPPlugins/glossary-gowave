<?php
defined( 'ABSPATH' ) || exit;

/** Adds glossary links to the body of the chosen content types (posts by default) and loads the tooltip. */
final class GW_Glossary_Autolink {
	private static ?GW_Glossary_Linker $linker = null;

	public static function register_hooks(): void {
		add_filter( 'the_content', array( self::class, 'filter_content' ), 20 );
	}

	public static function filter_content( $content ) {
		if ( ! is_string( $content ) || '' === $content || ! self::applies() ) {
			return $content;
		}
		$linker = self::linker();
		$out    = $linker->link( $content );
		if ( $linker->linked_count() > 0 ) {
			self::enqueue();
		}
		return $out;
	}

	/** The shared linker, built on first use from the dictionary. */
	public static function linker(): GW_Glossary_Linker {
		self::$linker ??= new GW_Glossary_Linker( GW_Glossary_Dictionary::entries() );
		return self::$linker;
	}

	/**
	 * Post types whose content gets glossary links, as chosen under Glossary → Appearance.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return self::sanitize_post_types( GW_Glossary_Settings::get()['post_types'] ?? array( 'post' ), self::allowed_post_types() );
	}

	/**
	 * Keeps the post types that are allowed, in the order given, without repeats.
	 * An empty result falls back to posts. 'attachment' is never accepted.
	 *
	 * @param mixed    $input   Submitted or stored value.
	 * @param string[] $allowed Post types that may be chosen.
	 * @return string[]
	 */
	public static function sanitize_post_types( $input, array $allowed ): array {
		$out = array();
		foreach ( is_array( $input ) ? $input : array() as $type ) {
			if ( is_string( $type ) && 'attachment' !== $type && in_array( $type, $allowed, true ) && ! in_array( $type, $out, true ) ) {
				$out[] = $type;
			}
		}
		return $out ? $out : array( 'post' );
	}

	/** Public post types an administrator may choose: not attachments, and not the glossary itself (an entry would link its own title). */
	public static function allowed_post_types(): array {
		$types = array_keys( get_post_types( array( 'public' => true ) ) );
		return array_values( array_diff( $types, array( 'attachment', GW_Glossary_Names::NATIVE['post_type'], GW_Glossary_Names::LEGACY['post_type'] ) ) );
	}

	/** Settings sanitiser of the post_types field. */
	public static function sanitize_field( $raw ): array {
		return self::sanitize_post_types( $raw, self::allowed_post_types() );
	}

	/** Checkboxes for the settings page: one per public post type. */
	public static function render_post_types( string $name, $value, string $id ): string {
		$value = is_array( $value ) ? $value : array( 'post' );
		$html  = '';
		foreach ( self::allowed_post_types() as $type ) {
			$object = get_post_type_object( $type );
			$html  .= '<label style="display:block;margin:0 0 4px"><input type="checkbox" name="' . esc_attr( $name . '[]' ) . '" value="' . esc_attr( $type ) . '"' . checked( in_array( $type, $value, true ), true, false ) . '> ' . esc_html( $object ? $object->labels->name : $type ) . '</label>';
		}
		return $html;
	}

	private static function applies(): bool {
		if ( ! GW_Glossary_Settings::get()['autolink'] || is_admin() || is_feed() || wp_is_json_request() || ! is_singular( self::post_types() ) ) {
			return false;
		}
		if ( ! empty( $_GET['et_fb'] ) || doing_filter( 'get_the_excerpt' ) || post_password_required() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		return get_the_ID() === get_queried_object_id();
	}

	/** Loads the tooltip style and script once. */
	public static function enqueue(): void {
		if ( wp_script_is( 'gw-glossary-tooltip', 'enqueued' ) ) {
			return;
		}
		GW_Glossary_Settings::enqueue_style( 'gw-glossary-tooltip', 'tooltip.css' );
		wp_enqueue_script( 'gw-glossary-tooltip', GW_GLOSSARY_URL . 'assets/tooltip.js', array(), GW_GLOSSARY_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script( 'gw-glossary-tooltip', 'gwGlossaryTooltip', array( 'readMore' => GW_Glossary_Settings::read_more() ) );
	}
}
