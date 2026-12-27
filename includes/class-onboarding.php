<?php
defined( 'ABSPATH' ) || exit;

/**
 * First-run welcome: after activation, if no page shows the glossary index yet,
 * offer to create one. Sites migrating from CM already have it and never see the notice.
 */
final class GW_Glossary_Onboarding {
	public const OPTION = 'gw_glossary_welcome';
	private const NONCE = 'gw_glossary_welcome';

	/** True when the content contains [gw_glossary …] or [glossary …]. Pure PHP. */
	public static function has_index_shortcode( string $content ): bool {
		return 1 === preg_match( '/\[(?:gw_glossary|glossary)(?=[\s\]\/])/', $content );
	}

	public static function activate(): void {
		add_option( self::OPTION, 1, '', false );
	}

	public static function register_hooks(): void {
		add_action( 'admin_notices', array( self::class, 'notice' ) );
		add_action( 'admin_post_gw_glossary_create_page', array( self::class, 'create_page' ) );
		add_action( 'admin_post_gw_glossary_dismiss_welcome', array( self::class, 'dismiss' ) );
	}

	/** First page (published first) whose content shows the index shortcode; 0 when none. */
	public static function index_page_id(): int {
		global $wpdb;
		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status IN ('publish','draft','pending','private','future') AND ( post_content LIKE %s OR post_content LIKE %s ) ORDER BY post_status = 'publish' DESC, ID ASC",
				'%' . $wpdb->esc_like( '[gw_glossary' ) . '%',
				'%' . $wpdb->esc_like( '[glossary' ) . '%'
			)
		);
		foreach ( $ids as $id ) {
			if ( self::has_index_shortcode( (string) get_post_field( 'post_content', (int) $id ) ) ) {
				return (int) $id;
			}
		}
		return 0;
	}

	public static function notice(): void {
		if ( ! get_option( self::OPTION ) || 'legacy' === GW_Glossary_Names::mode() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( self::index_page_id() ) {
			delete_option( self::OPTION );
			return;
		}
		$action = static fn( $name ) => wp_nonce_url( admin_url( 'admin-post.php?action=' . $name ), self::NONCE );
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Go Wave Glossary is active.', 'glossary-gowave' ) . '</strong> '
			. esc_html__( 'Add your entries under Glossary, then create the page that shows the A–Z index with search.', 'glossary-gowave' ) . '</p><p>'
			. '<a class="button button-primary" href="' . esc_url( $action( 'gw_glossary_create_page' ) ) . '">' . esc_html__( 'Create the glossary page', 'glossary-gowave' ) . '</a> '
			. '<a class="button" href="' . esc_url( $action( 'gw_glossary_dismiss_welcome' ) ) . '">' . esc_html__( 'Not now', 'glossary-gowave' ) . '</a> '
			. '<a href="' . esc_url( GW_Glossary_Shortcodes_Screen::url() ) . '">' . esc_html__( 'See the shortcodes', 'glossary-gowave' ) . '</a></p></div>';
	}

	private static function check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'glossary-gowave' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
	}

	public static function create_page(): void {
		self::check();
		$id = self::index_page_id();
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => __( 'Glossary', 'glossary-gowave' ),
					'post_content' => '[gw_glossary count="yes"]',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				wp_die( esc_html( $id->get_error_message() ) );
			}
		}
		delete_option( self::OPTION );
		wp_safe_redirect( (string) get_edit_post_link( (int) $id, 'raw' ) );
		exit;
	}

	public static function dismiss(): void {
		self::check();
		delete_option( self::OPTION );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
