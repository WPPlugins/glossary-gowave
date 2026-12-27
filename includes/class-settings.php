<?php
defined( 'ABSPATH' ) || exit;

/**
 * Appearance settings: one page, three groups, live preview.
 * Every visual field maps to a CSS variable, so changing a value never
 * requires touching templates or rebuilding links.
 */
final class GW_Glossary_Settings {
	public const OPTION = 'gw_glossary_settings';
	private const PAGE  = 'gw-glossary-settings';

	/**
	 * Field schema. type: color | int | bool | choice | text.
	 * var: CSS variable; css: value => CSS for bool/choice; unit for int.
	 */
	public const FIELDS = array(
		// Tooltip.
		'tip_bg'          => array( 'group' => 'tooltip', 'type' => 'color', 'default' => '#111111', 'var' => '--gw-tip-bg' ),
		'tip_text'        => array( 'group' => 'tooltip', 'type' => 'color', 'default' => '#ffffff', 'var' => '--gw-tip-text' ),
		'tip_link'        => array( 'group' => 'tooltip', 'type' => 'color', 'default' => '#ffffff', 'var' => '--gw-tip-link' ),
		'tip_width'       => array( 'group' => 'tooltip', 'type' => 'int', 'default' => 320, 'min' => 220, 'max' => 480, 'step' => 10, 'unit' => 'px', 'var' => '--gw-tip-width' ),
		'tip_font'        => array( 'group' => 'tooltip', 'type' => 'int', 'default' => 14, 'min' => 12, 'max' => 20, 'step' => 1, 'unit' => 'px', 'var' => '--gw-tip-font' ),
		'tip_radius'      => array( 'group' => 'tooltip', 'type' => 'int', 'default' => 10, 'min' => 0, 'max' => 24, 'step' => 1, 'unit' => 'px', 'var' => '--gw-tip-radius' ),
		'tip_shadow'      => array( 'group' => 'tooltip', 'type' => 'bool', 'default' => true, 'var' => '--gw-tip-shadow', 'css' => array( 1 => '0 8px 24px rgba(0,0,0,.18)', 0 => 'none' ) ),
		'read_more'       => array( 'group' => 'tooltip', 'type' => 'text', 'default' => '', 'max' => 60 ),
		// Linked words in articles.
		'autolink'        => array( 'group' => 'links', 'type' => 'bool', 'default' => true ),
		'post_types'      => array( 'group' => 'links', 'type' => 'custom', 'default' => array( 'post' ), 'sanitize' => array( 'GW_Glossary_Autolink', 'sanitize_field' ), 'render' => array( 'GW_Glossary_Autolink', 'render_post_types' ) ),
		'underline_style' => array( 'group' => 'links', 'type' => 'choice', 'default' => 'dotted', 'var' => '--gw-underline-style', 'css' => array( 'dotted' => 'dotted', 'dashed' => 'dashed', 'solid' => 'solid', 'wavy' => 'wavy' ) ),
		'underline_color' => array( 'group' => 'links', 'type' => 'color', 'default' => '', 'var' => '--gw-underline' ),
		'link_color'      => array( 'group' => 'links', 'type' => 'choice', 'default' => 'text', 'var' => '--gw-link-color', 'css' => array( 'text' => 'inherit', 'underline' => 'var(--gw-underline)', 'tooltip' => 'var(--gw-tip-bg)' ) ),
		// Glossary page.
		'search'          => array( 'group' => 'index', 'type' => 'bool', 'default' => true ),
		'count'           => array( 'group' => 'index', 'type' => 'bool', 'default' => false ),
		'excerpt'         => array( 'group' => 'index', 'type' => 'bool', 'default' => true, 'var' => '--gw-excerpt', 'css' => array( 1 => 'block', 0 => 'none' ) ),
		'columns'         => array( 'group' => 'index', 'type' => 'choice', 'default' => 'auto', 'var' => '--gw-columns', 'css' => array( 'auto' => 'repeat(auto-fill,minmax(240px,1fr))', '1' => 'minmax(0,1fr)', '2' => 'repeat(2,minmax(0,1fr))', '3' => 'repeat(3,minmax(0,1fr))' ) ),
		'letter_bg'       => array( 'group' => 'index', 'type' => 'color', 'default' => '', 'var' => '--gw-letter-bg' ),
		'letter_text'     => array( 'group' => 'index', 'type' => 'color', 'default' => '', 'var' => '--gw-letter-text' ),
		'letter_shape'    => array( 'group' => 'index', 'type' => 'choice', 'default' => 'rounded', 'var' => '--gw-letter-radius', 'css' => array( 'square' => '0', 'rounded' => '8px', 'circle' => '50%' ) ),
		'heading_color'   => array( 'group' => 'index', 'type' => 'color', 'default' => '', 'var' => '--gw-heading' ),
		'title_color'     => array( 'group' => 'index', 'type' => 'color', 'default' => '', 'var' => '--gw-title' ),
		// Addresses (native mode only: legacy keeps the CM Tooltip slugs).
		'base_entry'      => array( 'group' => 'addresses', 'type' => 'slug', 'default' => 'glossary' ),
		'base_category'   => array( 'group' => 'addresses', 'type' => 'slug', 'default' => 'glossary-categories' ),
		'base_tag'        => array( 'group' => 'addresses', 'type' => 'slug', 'default' => 'glossary-tags' ),
	);

	private const BASES        = array( 'base_entry', 'base_category', 'base_tag' );
	private const SLUG_BLOCKED = array( 'wp-admin', 'wp-content', 'wp-includes', 'feed', 'page', 'comments' );
	private const FLUSH_FLAG   = 'gw_glossary_flush_rewrite';

	/**
	 * Built-in fields plus any added through the 'gw_glossary_settings_fields' filter
	 * (Pro). A field needs group, type and default; type 'custom' also needs callable
	 * 'sanitize' and 'render'.
	 */
	public static function fields(): array {
		$fields = self::FIELDS;
		$extra  = function_exists( 'apply_filters' ) ? apply_filters( 'gw_glossary_settings_fields', array() ) : array();
		foreach ( is_array( $extra ) ? $extra : array() as $key => $f ) {
			if ( is_string( $key ) && ! isset( $fields[ $key ] ) && is_array( $f ) && isset( $f['group'], $f['type'] ) && array_key_exists( 'default', $f ) ) {
				$fields[ $key ] = $f;
			}
		}
		return $fields;
	}

	public static function defaults(): array {
		return array_map( static fn( $f ) => $f['default'], self::fields() );
	}

	public static function get(): array {
		$saved = get_option( self::OPTION );
		return self::validate( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Pure slug normalisation: lowercase ASCII letters, digits and single
	 * hyphens; a blocked or empty result becomes the default.
	 */
	public static function slug_value( string $raw, string $default ): string {
		if ( function_exists( 'sanitize_title' ) ) {
			$raw = sanitize_title( $raw );
		} else {
			// Outside WordPress (unit runner): iconv//TRANSLIT is platform dependent, so map common accents explicitly.
			$raw = strtr( $raw, array( 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c', 'À' => 'a', 'È' => 'e', 'É' => 'e', 'Ì' => 'i', 'Ò' => 'o', 'Ù' => 'u' ) );
		}
		$slug = trim( preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $raw ) ), '-' );
		$slug = trim( preg_replace( '/-{2,}/', '-', $slug ), '-' );
		return ( '' === $slug || in_array( $slug, self::SLUG_BLOCKED, true ) ) ? $default : $slug;
	}

	/** The three bases must be different: a later duplicate goes back to its default (or default-2). */
	private static function dedupe_bases( array $out ): array {
		$taken = array();
		foreach ( self::BASES as $key ) {
			if ( in_array( $out[ $key ], $taken, true ) ) {
				$out[ $key ] = self::FIELDS[ $key ]['default'];
				if ( in_array( $out[ $key ], $taken, true ) ) {
					$out[ $key ] .= '-2';
				}
			}
			$taken[] = $out[ $key ];
		}
		return $out;
	}

	/** ID of a page already using this address (it would shadow or be shadowed by the glossary), or null. */
	public static function base_clash( string $slug ): ?int {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		return ( $page && 'trash' !== $page->post_status ) ? (int) $page->ID : null;
	}

	/** Re-checks stored values: unknown keys dropped, missing keys get their default. Pure PHP. */
	public static function validate( array $stored ): array {
		$out = array();
		foreach ( self::fields() as $key => $f ) {
			$out[ $key ] = array_key_exists( $key, $stored ) ? self::field_value( $key, $stored[ $key ] ) : $f['default'];
		}
		return self::dedupe_bases( $out );
	}

	/**
	 * Sanitises a form submission. Missing checkboxes mean "off". Saved values of
	 * fields this form does not show (Pro fields while running as free, e.g. after
	 * a licence lapses) are kept as they are, so a free save never wipes them.
	 * Pure PHP when $saved is given; otherwise the stored option is read.
	 */
	public static function sanitize( $input, ?array $saved = null ): array {
		$input = is_array( $input ) ? $input : array();
		if ( null === $saved ) {
			$saved = function_exists( 'get_option' ) ? get_option( self::OPTION ) : array();
			$saved = is_array( $saved ) ? $saved : array();
		}
		$hidden = array_diff_key( $saved, self::fields(), array( 'reset' => true ) );
		if ( ! empty( $input['reset'] ) ) {
			return self::defaults() + $hidden;
		}
		$out = array();
		foreach ( self::fields() as $key => $f ) {
			$out[ $key ] = self::field_value( $key, $input[ $key ] ?? null );
		}
		return self::dedupe_bases( $out ) + $hidden;
	}

	/** One value, checked against its field type; invalid values become the default. */
	private static function field_value( string $key, $raw ) {
		$f = self::fields()[ $key ];
		switch ( $f['type'] ) {
			case 'custom':
				return isset( $f['sanitize'] ) && is_callable( $f['sanitize'] ) ? call_user_func( $f['sanitize'], $raw ) : $f['default'];
			case 'color':
				$raw = trim( (string) $raw );
				if ( '' === $raw && '' === $f['default'] ) {
					return ''; // Empty means "use the theme colour"; fields with a real default restore it instead.
				}
				return preg_match( '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $raw ) ? $raw : $f['default'];
			case 'int':
				return is_numeric( $raw ) ? max( $f['min'], min( $f['max'], (int) $raw ) ) : $f['default'];
			case 'bool':
				return ! empty( $raw );
			case 'slug':
				return self::slug_value( is_scalar( $raw ) ? (string) $raw : '', $f['default'] );
			case 'choice':
				return isset( $f['css'][ (string) $raw ] ) ? (string) $raw : $f['default'];
			default:
				$text = preg_replace( '#<(script|style)[^>]*>.*?</\1>#is', '', (string) $raw );
				return mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) ), 0, $f['max'] );
		}
	}

	public static function css_value( string $key, $value ): ?string {
		$f = self::fields()[ $key ];
		if ( empty( $f['var'] ) ) {
			return null;
		}
		$value = self::field_value( $key, $value );
		switch ( $f['type'] ) {
			case 'bool':
				return $f['css'][ $value ? 1 : 0 ];
			case 'choice':
				return $f['css'][ $value ] ?? $f['css'][ $f['default'] ];
			case 'int':
				return (int) $value . $f['unit'];
			default:
				return '' === (string) $value ? null : (string) $value; // Empty colour: print nothing, the CSS fallback applies.
		}
	}

	public static function css_vars( array $s ): string {
		$decl = array();
		foreach ( self::FIELDS as $key => $f ) {
			$value = self::css_value( $key, $s[ $key ] ?? $f['default'] );
			if ( null !== $value ) {
				$decl[] = $f['var'] . ':' . $value;
			}
		}
		return ':root{' . implode( ';', $decl ) . '}';
	}

	public static function read_more(): string {
		$text = self::get()['read_more'];
		return '' !== $text ? $text : __( 'Read the entry →', 'glossary-gowave' );
	}

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'admin_assets' ) );
		foreach ( array( 'add_option_', 'update_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . self::OPTION, array( 'GW_Glossary_Dictionary', 'invalidate' ) );
		}
		add_action( 'add_option_' . self::OPTION, array( self::class, 'on_added' ), 10, 2 );
		add_action( 'update_option_' . self::OPTION, array( self::class, 'on_updated' ), 10, 2 );
		add_action( 'init', array( self::class, 'maybe_flush' ), 99 );
	}

	/** Flags a rewrite flush when an address changed; the flush runs on the next init, after registration. */
	public static function on_updated( $old, $new ): void {
		$old = self::validate( is_array( $old ) ? $old : array() );
		$new = self::validate( is_array( $new ) ? $new : array() );
		foreach ( self::BASES as $key ) {
			if ( $old[ $key ] !== $new[ $key ] ) {
				update_option( self::FLUSH_FLAG, 1, false );
				return;
			}
		}
	}

	public static function on_added( $option, $value ): void {
		self::on_updated( array(), $value );
	}

	public static function maybe_flush(): void {
		if ( get_option( self::FLUSH_FLAG ) ) {
			delete_option( self::FLUSH_FLAG );
			flush_rewrite_rules( false );
		}
	}

	private static bool $vars_added = false;

	/** Enqueues a front-end stylesheet with the colour variables attached, printed together. */
	public static function enqueue_style( string $handle, string $file ): void {
		wp_enqueue_style( $handle, GW_GLOSSARY_URL . 'assets/' . $file, array(), GW_GLOSSARY_VERSION );
		if ( ! self::$vars_added ) {
			wp_add_inline_style( $handle, self::css_vars( self::get() ) );
			self::$vars_added = true;
		}
	}

	public static function menu(): void {
		add_submenu_page( 'edit.php?post_type=' . GW_Glossary_Names::post_type(), __( 'Glossary appearance', 'glossary-gowave' ), __( 'Appearance', 'glossary-gowave' ), 'manage_options', self::PAGE, array( self::class, 'render' ) );
	}

	public static function register_setting(): void {
		register_setting( self::PAGE, self::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( self::class, 'sanitize' ), 'default' => self::defaults() ) );
	}

	/**
	 * Pure: admin hook suffix of the Appearance page. WordPress names a submenu
	 * of edit.php?post_type=X "X_page_<slug>", so it follows the content type.
	 */
	public static function screen_hook( string $post_type ): string {
		return $post_type . '_page_' . self::PAGE;
	}

	public static function admin_assets( string $hook ): void {
		if ( self::screen_hook( GW_Glossary_Names::post_type() ) !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'gw-glossary-tooltip', GW_GLOSSARY_URL . 'assets/tooltip.css', array(), GW_GLOSSARY_VERSION );
		wp_enqueue_style( 'gw-glossary-index', GW_GLOSSARY_URL . 'assets/index.css', array(), GW_GLOSSARY_VERSION );
		wp_enqueue_style( 'gw-glossary-admin', GW_GLOSSARY_URL . 'assets/admin.css', array(), GW_GLOSSARY_VERSION );
		wp_add_inline_style( 'gw-glossary-admin', self::css_vars( self::get() ) );
		wp_enqueue_script( 'gw-glossary-admin', GW_GLOSSARY_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), GW_GLOSSARY_VERSION, true );
		wp_localize_script(
			'gw-glossary-admin',
			'gwGlossaryAdmin',
			array(
				'fields'   => array_map( static fn( $f ) => array_intersect_key( $f, array_flip( array( 'type', 'var', 'css', 'unit' ) ) ), self::fields() ),
				'readMore' => __( 'Read the entry →', 'glossary-gowave' ),
				'reset'    => __( 'Restore all default values?', 'glossary-gowave' ),
			)
		);
	}

	/** Labels and help texts, in the order shown. */
	private static function labels(): array {
		$labels = array(
			'tooltip' => array(
				'title'  => __( 'Tooltip', 'glossary-gowave' ),
				'intro'  => __( 'The box that opens on a glossary word.', 'glossary-gowave' ),
				'fields' => array(
					'tip_bg'     => array( __( 'Background', 'glossary-gowave' ), '' ),
					'tip_text'   => array( __( 'Text colour', 'glossary-gowave' ), '' ),
					'tip_link'   => array( __( 'Link colour', 'glossary-gowave' ), __( 'The link to the full entry.', 'glossary-gowave' ) ),
					'read_more'  => array( __( 'Link text', 'glossary-gowave' ), __( 'Leave empty to use «Read the entry →».', 'glossary-gowave' ) ),
					'tip_width'  => array( __( 'Maximum width', 'glossary-gowave' ), __( 'On phones it never exceeds the screen.', 'glossary-gowave' ) ),
					'tip_font'   => array( __( 'Text size', 'glossary-gowave' ), '' ),
					'tip_radius' => array( __( 'Rounded corners', 'glossary-gowave' ), '' ),
					'tip_shadow' => array( __( 'Shadow', 'glossary-gowave' ), __( 'Show a soft shadow under the box', 'glossary-gowave' ) ),
				),
			),
			'links'   => array(
				'title'  => __( 'Linked words', 'glossary-gowave' ),
				'intro'  => __( 'Where and how glossary words are linked. Only the first time a word appears is linked.', 'glossary-gowave' ),
				'fields' => array(
					'autolink'        => array( __( 'Automatic links', 'glossary-gowave' ), __( 'Link glossary words automatically', 'glossary-gowave' ) ),
					'post_types'      => array( __( 'Where words are linked', 'glossary-gowave' ), __( 'Glossary words are linked in the text of the content types you tick.', 'glossary-gowave' ) ),
					'underline_style' => array( __( 'Underline', 'glossary-gowave' ), '' ),
					'underline_color' => array( __( 'Underline colour', 'glossary-gowave' ), '' ),
					'link_color'      => array( __( 'Word colour', 'glossary-gowave' ), '' ),
				),
			),
			'index'   => array(
				'title'  => __( 'Glossary page', 'glossary-gowave' ),
				'intro'  => __( 'The A–Z index on the glossary page and on the category pages.', 'glossary-gowave' ),
				'fields' => array(
					'search'        => array( __( 'Search', 'glossary-gowave' ), __( 'Show the search box', 'glossary-gowave' ) ),
					'count'         => array( __( 'Number of entries', 'glossary-gowave' ), __( 'Show the number of entries above the index', 'glossary-gowave' ) ),
					'excerpt'       => array( __( 'Short description', 'glossary-gowave' ), __( 'Show a short description under each entry', 'glossary-gowave' ) ),
					'columns'       => array( __( 'Columns', 'glossary-gowave' ), __( 'On phones there is always one column.', 'glossary-gowave' ) ),
					'letter_bg'     => array( __( 'Letter buttons', 'glossary-gowave' ), '' ),
					'letter_text'   => array( __( 'Letter text', 'glossary-gowave' ), '' ),
					'letter_shape'  => array( __( 'Letter shape', 'glossary-gowave' ), '' ),
					'heading_color' => array( __( 'Letter headings', 'glossary-gowave' ), __( 'Also used when hovering a letter.', 'glossary-gowave' ) ),
					'title_color'   => array( __( 'Entry titles', 'glossary-gowave' ), '' ),
				),
			),
			'addresses' => array(
				'title'  => __( 'Addresses', 'glossary-gowave' ),
				'intro'  => __( 'The first part of the web address of entries, categories and tags. Letters, numbers and hyphens only.', 'glossary-gowave' ),
				'fields' => array(
					'base_entry'    => array( __( 'Entries', 'glossary-gowave' ), '' ),
					'base_category' => array( __( 'Categories', 'glossary-gowave' ), '' ),
					'base_tag'      => array( __( 'Tags', 'glossary-gowave' ), '' ),
				),
			),
		);
		/**
		 * Labels and help texts of the settings groups: $labels[group]['fields'][key] = array( label, help ).
		 *
		 * @param array $labels Groups as built above.
		 */
		$filtered = apply_filters( 'gw_glossary_settings_labels', $labels );
		return is_array( $filtered ) ? $filtered : $labels;
	}

	private static function choice_labels(): array {
		return array(
			'underline_style' => array( 'dotted' => __( 'Dotted', 'glossary-gowave' ), 'dashed' => __( 'Dashed', 'glossary-gowave' ), 'solid' => __( 'Solid line', 'glossary-gowave' ), 'wavy' => __( 'Wavy', 'glossary-gowave' ) ),
			'link_color'      => array( 'text' => __( 'Same as the article text', 'glossary-gowave' ), 'underline' => __( 'Same as the underline', 'glossary-gowave' ), 'tooltip' => __( 'Same as the tooltip background', 'glossary-gowave' ) ),
			'columns'         => array( 'auto' => __( 'Automatic', 'glossary-gowave' ), '1' => '1', '2' => '2', '3' => '3' ),
			'letter_shape'    => array( 'square' => __( 'Square', 'glossary-gowave' ), 'rounded' => __( 'Rounded', 'glossary-gowave' ), 'circle' => __( 'Circle', 'glossary-gowave' ) ),
		);
	}

	/** Tags and attributes the settings fields print (field_html() and custom renderers), for wp_kses() at output. */
	public static function allowed_field_html(): array {
		$data = array( 'data-*' => true );
		return array(
			'tr'     => array(),
			'th'     => array( 'scope' => true ),
			'td'     => array(),
			'label'  => array( 'for' => true, 'style' => true ),
			'input'  => array( 'type' => true, 'class' => true, 'id' => true, 'name' => true, 'value' => true, 'checked' => true, 'disabled' => true, 'min' => true, 'max' => true, 'step' => true, 'maxlength' => true, 'placeholder' => true, 'data-default-color' => true ) + $data,
			'output' => array( 'for' => true ),
			'select' => array( 'id' => true, 'name' => true ) + $data,
			'option' => array( 'value' => true, 'selected' => true ),
			'p'      => array( 'class' => true, 'style' => true ),
			'code'   => array(),
		);
	}

	private static function field_html( string $key, $value, string $label, string $help ): string {
		$f    = self::fields()[ $key ];
		$name = esc_attr( self::OPTION . '[' . $key . ']' );
		$id   = esc_attr( 'gw-' . $key );
		$data = ' data-gw-field="' . esc_attr( $key ) . '"';
		if ( 'color' === $f['type'] && '' === $f['default'] ) {
			$help = trim( $help . ' ' . __( 'Leave empty to use the theme colour.', 'glossary-gowave' ) );
		}
		$desc = '' !== $help && 'bool' !== $f['type'] ? '<p class="description">' . esc_html( $help ) . '</p>' : '';
		switch ( $f['type'] ) {
			case 'custom':
				$input = isset( $f['render'] ) && is_callable( $f['render'] ) ? (string) call_user_func( $f['render'], self::OPTION . '[' . $key . ']', $value, $id ) : '';
				break;
			case 'color':
				$input = '<input type="text" class="gw-color" id="' . $id . '" name="' . $name . '" value="' . esc_attr( $value ) . '" data-default-color="' . esc_attr( $f['default'] ) . '"' . $data . '>';
				break;
			case 'int':
				$input = '<input type="range" id="' . $id . '" name="' . $name . '" value="' . (int) $value . '" min="' . (int) $f['min'] . '" max="' . (int) $f['max'] . '" step="' . (int) $f['step'] . '"' . $data . '> <output for="' . $id . '">' . (int) $value . ' ' . esc_html( $f['unit'] ) . '</output>';
				break;
			case 'bool':
				$input = '<label><input type="checkbox" id="' . $id . '" name="' . $name . '" value="1"' . checked( (bool) $value, true, false ) . $data . '> ' . esc_html( $help ) . '</label>';
				break;
			case 'choice':
				$input = '<select id="' . $id . '" name="' . $name . '"' . $data . '>';
				foreach ( self::choice_labels()[ $key ] as $choice => $choice_label ) {
					$input .= '<option value="' . esc_attr( $choice ) . '"' . selected( (string) $value, (string) $choice, false ) . '>' . esc_html( $choice_label ) . '</option>';
				}
				$input .= '</select>';
				break;
			case 'slug':
				$legacy = 'legacy' === GW_Glossary_Names::mode();
				$input  = ( $legacy ? '<input type="hidden" name="' . $name . '" value="' . esc_attr( $value ) . '">' : '' )
					. '<code>' . esc_html( trailingslashit( home_url() ) ) . '</code><input type="text" class="regular-text code" id="' . $id . '"' . ( $legacy ? ' disabled' : ' name="' . $name . '"' ) . ' value="' . esc_attr( $value ) . '" maxlength="60" placeholder="' . esc_attr( $f['default'] ) . '"' . $data . '><code>/</code>';
				$clash_id = $legacy ? null : self::base_clash( (string) $value );
				if ( null !== $clash_id ) {
					$desc .= '<p class="description" style="color:#b32d2e">' . esc_html( sprintf( /* translators: %s: page title */ __( 'A page called “%s” already uses this address. Choose another one, or the page and the glossary will compete.', 'glossary-gowave' ), get_the_title( $clash_id ) ) ) . '</p>';
				}
				break;
			default:
				$input = '<input type="text" class="regular-text" id="' . $id . '" name="' . $name . '" value="' . esc_attr( $value ) . '" maxlength="' . (int) $f['max'] . '" placeholder="' . esc_attr__( 'Read the entry →', 'glossary-gowave' ) . '"' . $data . '>';
		}
		$th = 'bool' === $f['type'] ? esc_html( $label ) : '<label for="' . $id . '">' . esc_html( $label ) . '</label>';
		return '<tr><th scope="row">' . $th . '</th><td>' . $input . $desc . '</td></tr>';
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get();
		echo '<div class="wrap gw-settings"><h1>' . esc_html__( 'Glossary appearance', 'glossary-gowave' ) . '</h1>';
		echo '<p class="gw-settings__lead">' . esc_html__( 'Changes appear in the preview straight away and on the site after you save.', 'glossary-gowave' ) . '</p>';
		echo '<div class="gw-settings__layout"><form method="post" action="options.php" class="gw-settings__form">';
		settings_fields( self::PAGE );
		foreach ( self::labels() as $gkey => $group ) {
			echo '<div class="gw-settings__card"><h2>' . esc_html( $group['title'] ) . '</h2><p class="gw-settings__intro">' . esc_html( $group['intro'] ) . '</p>';
			if ( 'addresses' === $gkey && 'legacy' === GW_Glossary_Names::mode() ) {
				echo '<p class="gw-settings__intro"><strong>' . esc_html__( 'This site still uses the CM Tooltip addresses, so they cannot be changed here. They become editable after you convert the entries to Go Wave Glossary.', 'glossary-gowave' ) . '</strong></p>';
			}
			echo '<table class="form-table" role="presentation">';
			$known = self::fields();
			foreach ( $group['fields'] as $key => list( $label, $help ) ) {
				if ( ! isset( $known[ $key ] ) ) {
					continue;
				}
				echo wp_kses( self::field_html( $key, $s[ $key ], $label, $help ), self::allowed_field_html() );
			}
			echo '</table></div>';
		}
		echo '<p class="submit">';
		submit_button( __( 'Save changes', 'glossary-gowave' ), 'primary', 'submit', false );
		echo ' <button type="submit" class="button" name="' . esc_attr( self::OPTION . '[reset]' ) . '" value="1" data-gw-reset>' . esc_html__( 'Restore defaults', 'glossary-gowave' ) . '</button></p></form>';
		self::render_preview();
		echo '</div>';
		echo '<p class="description">' . esc_html__( 'To place the index or a tooltip by hand, see the', 'glossary-gowave' ) . ' <a href="' . esc_url( GW_Glossary_Shortcodes_Screen::url() ) . '">' . esc_html__( 'Shortcodes page', 'glossary-gowave' ) . '</a>.</p>';
		echo '</div>';
	}

	private static function render_preview(): void {
		?>
		<aside class="gw-settings__preview" aria-label="<?php esc_attr_e( 'Preview', 'glossary-gowave' ); ?>">
			<h2><?php esc_html_e( 'Preview', 'glossary-gowave' ); ?></h2>
			<div class="gw-preview__article">
				<p><?php echo wp_kses_post( sprintf( /* translators: %s: example linked word */ __( 'A page built with %s in mind works for every visitor, whatever their device.', 'glossary-gowave' ), '<a class="gw-gloss" href="#" data-gw-preview-word>' . esc_html__( 'accessibility', 'glossary-gowave' ) . '</a>' ) ); ?></p>
				<div class="gw-tip gw-tip--static"><strong class="gw-tip__title"><?php esc_html_e( 'Accessibility', 'glossary-gowave' ); ?></strong><div><?php esc_html_e( 'Designing pages that everyone can use, including people who rely on a screen reader or a keyboard.', 'glossary-gowave' ); ?></div><a class="gw-tip__more" href="#" data-gw-preview-more><?php echo esc_html( self::read_more() ); ?></a></div>
			</div>
			<div class="gw-glossary gw-preview__index">
				<?php $gw_count = GW_Glossary_Shortcodes::published_count(); ?>
				<p class="gw-glossary__count" data-gw-preview="count"><?php echo esc_html( sprintf( /* translators: %s: number of glossary entries */ _n( '%s entry', '%s entries', $gw_count, 'glossary-gowave' ), number_format_i18n( $gw_count ) ) ); ?></p>
				<div class="gw-glossary__search" data-gw-preview="search"><input type="search" placeholder="<?php esc_attr_e( 'Type a word…', 'glossary-gowave' ); ?>" disabled></div>
				<nav class="gw-glossary__letters"><a href="#">A</a><a href="#">B</a><a href="#">C</a><span aria-disabled="true">Q</span></nav>
				<section class="gw-glossary__section"><h3>A</h3><ul>
					<li><a href="#"><?php esc_html_e( 'Above the fold', 'glossary-gowave' ); ?></a><p><?php esc_html_e( 'The part of a page visible without scrolling.', 'glossary-gowave' ); ?></p></li>
					<li><a href="#"><?php esc_html_e( 'Accessibility', 'glossary-gowave' ); ?></a><p><?php esc_html_e( 'Designing pages that everyone can use.', 'glossary-gowave' ); ?></p></li>
				</ul></section>
			</div>
		</aside>
		<?php
	}
}
