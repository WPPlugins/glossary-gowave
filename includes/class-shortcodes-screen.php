<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admin page "Shortcodes": every shortcode of the plugin, with a live
 * generator for the two that take options. The script is assets/shortcodes.js.
 */
final class GW_Glossary_Shortcodes_Screen {
	public const PAGE = 'gw-glossary-shortcodes';

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . GW_Glossary_Names::post_type() . '&page=' . self::PAGE );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . GW_Glossary_Names::post_type(),
			__( 'Glossary shortcodes', 'glossary-gowave' ),
			__( 'Shortcodes', 'glossary-gowave' ),
			'edit_posts',
			self::PAGE,
			array( self::class, 'render' )
		);
	}

	public static function assets( $hook ): void {
		if ( GW_Glossary_Names::post_type() . '_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'gw-glossary-admin', GW_GLOSSARY_URL . 'assets/admin.css', array(), GW_GLOSSARY_VERSION );
		wp_enqueue_script( 'gw-glossary-shortcodes', GW_GLOSSARY_URL . 'assets/shortcodes.js', array(), GW_GLOSSARY_VERSION, true );
		wp_localize_script(
			'gw-glossary-shortcodes',
			'gwGlossaryShortcodes',
			array(
				'copied'      => __( 'Copied', 'glossary-gowave' ),
				'copy'        => __( 'Copy', 'glossary-gowave' ),
				'placeholder' => __( 'text', 'glossary-gowave' ),
			)
		);
	}

	/** A read-only shortcode field with its Copy button. */
	private static function output( string $value, string $label ): string {
		return '<p class="gw-shortcodes__row"><input type="text" class="large-text code" readonly data-gw-output value="' . esc_attr( $value ) . '" aria-label="' . esc_attr( $label ) . '"> '
			. '<button type="button" class="button" data-gw-copy>' . esc_html__( 'Copy', 'glossary-gowave' ) . '</button></p>';
	}

	private static function yes_no_select( string $field, string $label ): string {
		return '<p><label>' . esc_html( $label ) . ' <select data-gw-field="' . esc_attr( $field ) . '">'
			. '<option value="">' . esc_html__( 'Follow the Appearance settings', 'glossary-gowave' ) . '</option>'
			. '<option value="yes">' . esc_html__( 'Yes', 'glossary-gowave' ) . '</option>'
			. '<option value="no">' . esc_html__( 'No', 'glossary-gowave' ) . '</option></select></label></p>';
	}

	private static function category_html(): string {
		if ( ! gw_glossary_is_pro() ) {
			return '<p class="description">' . esc_html__( 'Categories (Pro)', 'glossary-gowave' )
				. ' <a href="' . esc_url( gw_glossary_upgrade_url() ) . '">' . esc_html__( 'Upgrade', 'glossary-gowave' ) . '</a></p>';
		}
		$html = '<p><label>' . esc_html__( 'Category', 'glossary-gowave' ) . ' <select data-gw-field="category"><option value="">' . esc_html__( 'All entries', 'glossary-gowave' ) . '</option>';
		foreach ( GW_Glossary_Block::categories() as $cat ) {
			$html .= '<option value="' . esc_attr( $cat['slug'] ) . '">' . esc_html( $cat['name'] ) . '</option>';
		}
		return $html . '</select></label></p>';
	}

	private static function card( string $key, string $title, string $body ): string {
		return '<div class="gw-shortcodes__card" data-gw-card="' . esc_attr( $key ) . '"><h2>' . esc_html( $title ) . '</h2>' . $body . '</div>';
	}

	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		echo '<div class="wrap gw-shortcodes"><h1>' . esc_html__( 'Glossary shortcodes', 'glossary-gowave' ) . '</h1>';
		echo '<p class="gw-settings__lead">' . esc_html__( 'Choose the options and copy the shortcode into a page or an article. The shortcode updates as you choose.', 'glossary-gowave' ) . '</p>';

		echo wp_kses(
			self::card(
				'index',
				__( 'A–Z index', 'glossary-gowave' ),
				'<p>' . esc_html__( 'Shows the glossary index with the letter buttons. In the block editor you can also use the "Glossary index" block.', 'glossary-gowave' ) . '</p>'
				. self::yes_no_select( 'search', __( 'Search box', 'glossary-gowave' ) )
				. self::yes_no_select( 'count', __( 'Number of entries', 'glossary-gowave' ) )
				. self::category_html()
				. self::output( '[gw_glossary]', __( 'Shortcode', 'glossary-gowave' ) )
			),
			self::allowed_html()
		);

		$options = '';
		foreach ( GW_Glossary_Dictionary::entries() as $entry ) {
			$options .= '<option value="' . esc_attr( (string) $entry['title'] ) . '">';
		}
		echo wp_kses(
			self::card(
				'term',
				__( 'Tooltip by hand', 'glossary-gowave' ),
				'<p>' . esc_html__( 'Shows the tooltip of one entry on the words you wrap, whatever the "Automatic links" setting says.', 'glossary-gowave' ) . '</p>'
				. '<p><label>' . esc_html__( 'Entry', 'glossary-gowave' ) . ' <input type="text" class="regular-text" list="gw-shortcodes-entries" autocomplete="off" data-gw-field="entry"></label>'
				. '<span class="description"> ' . esc_html__( 'A title, or the number of the entry. Leave empty to use the text.', 'glossary-gowave' ) . '</span></p>'
				. '<datalist id="gw-shortcodes-entries">' . $options . '</datalist>'
				. '<p><label>' . esc_html__( 'Text', 'glossary-gowave' ) . ' <input type="text" class="regular-text" data-gw-field="text"></label></p>'
				. '<p class="description">' . esc_html__( 'Works in posts, pages and any other content.', 'glossary-gowave' ) . '</p>'
				. self::output( '[gw_glossary_term]' . __( 'text', 'glossary-gowave' ) . '[/gw_glossary_term]', __( 'Shortcode', 'glossary-gowave' ) )
			),
			self::allowed_html()
		);

		echo wp_kses(
			self::card(
				'zone',
				__( 'Zone without tooltips', 'glossary-gowave' ),
				'<p>' . esc_html__( 'Wrap a part of the page: glossary words inside it are not linked.', 'glossary-gowave' ) . '</p>'
				. self::output( '[gw_glossary_no_tooltips]' . __( 'text', 'glossary-gowave' ) . '[/gw_glossary_no_tooltips]', __( 'Shortcode', 'glossary-gowave' ) )
			),
			self::allowed_html()
		);

		if ( ! GW_Glossary_Shortcodes::from_cm() ) {
			echo '</div>';
			return;
		}
		echo wp_kses(
			self::card(
				'cm',
				__( 'CM Tooltip shortcodes', 'glossary-gowave' ),
				'<p>' . esc_html__( 'These keep working on sites that come from CM Tooltip Glossary. There is nothing to set.', 'glossary-gowave' ) . '</p>'
				. self::output( '[glossary]', '[glossary]' )
				. self::output( '[glossary_search]', '[glossary_search]' )
				. self::output( '[glossary_terms_amount]', '[glossary_terms_amount]' )
			),
			self::allowed_html()
		);
		echo '</div>';
	}

	/** Tags the cards use; wp_kses drops everything else. */
	private static function allowed_html(): array {
		$data = array( 'data-gw-field' => true, 'data-gw-output' => true, 'data-gw-copy' => true, 'data-gw-card' => true );
		return array(
			'div'      => array( 'class' => true ) + $data,
			'h2'       => array(),
			'p'        => array( 'class' => true ),
			'span'     => array( 'class' => true ),
			'a'        => array( 'href' => true ),
			'label'    => array(),
			'select'   => $data,
			'option'   => array( 'value' => true ),
			'datalist' => array( 'id' => true ),
			'input'    => array(
				'type'         => true,
				'class'        => true,
				'readonly'     => true,
				'value'        => true,
				'list'         => true,
				'autocomplete' => true,
				'aria-label'   => true,
			) + $data,
			'button'   => array( 'type' => true, 'class' => true ) + $data,
		);
	}
}
