<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admin screen to convert a CM Tooltip glossary to the plugin's own format
 * (and back), plus the legacy-mode notice that points to it.
 */
final class GW_Glossary_Migration_Screen {
	public const PAGE         = 'gw-glossary-migrate';
	private const DISMISS_KEY = 'gw_glossary_legacy_notice_dismissed';
	private const COUNTS      = array( 'posts', 'terms', 'meta', 'menu' );

	/**
	 * @param bool|null $divi Whether Divi is in use; null detects it on this site.
	 * @return string[]
	 */
	public static function manual_steps( ?bool $divi = null ): array {
		if ( null === $divi ) {
			$divi = self::is_divi( (string) get_template(), defined( 'ET_BUILDER_PLUGIN_VERSION' ) );
		}
		return array(
			__( 'Back up your site (database and files) before converting.', 'glossary-gowave' ),
			$divi
				? __( 'Reassign any theme or page-builder templates that were built for the old glossary content type, for example in Divi Theme Builder.', 'glossary-gowave' )
				: __( 'Reassign any theme or page-builder templates that were built for the old glossary content type.', 'glossary-gowave' ),
			__( 'Check menus and widgets that point at glossary categories.', 'glossary-gowave' ),
		);
	}

	/** Pure: true for the Divi or Extra theme (or a child of one) and for the Divi Builder plugin. */
	public static function is_divi( string $template, bool $builder_plugin ): bool {
		return $builder_plugin || in_array( $template, array( 'Divi', 'Extra' ), true );
	}

	/** Pure: the four counts from the gw_result query args, or null when absent. */
	public static function parse_result( $raw ): ?array {
		if ( ! is_array( $raw ) || ! isset( $raw['posts'] ) ) {
			return null;
		}
		$out = array();
		foreach ( self::COUNTS as $key ) {
			$out[ $key ] = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? max( 0, (int) $raw[ $key ] ) : 0;
		}
		return $out;
	}

	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_notices', array( self::class, 'legacy_notice' ) );
		add_action( 'admin_post_gw_glossary_convert', array( self::class, 'handle_convert' ) );
		add_action( 'admin_post_gw_glossary_revert', array( self::class, 'handle_revert' ) );
		add_action( 'admin_post_gw_glossary_dismiss_legacy', array( self::class, 'handle_dismiss' ) );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . GW_Glossary_Names::post_type() . '&page=' . self::PAGE );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . GW_Glossary_Names::post_type(),
			__( 'Convert glossary', 'glossary-gowave' ),
			__( 'Convert glossary', 'glossary-gowave' ),
			'manage_options',
			self::PAGE,
			array( self::class, 'render' )
		);
	}

	public static function legacy_notice(): void {
		if ( 'legacy' !== GW_Glossary_Names::mode() || ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), self::DISMISS_KEY, true ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || GW_Glossary_Names::post_type() !== $screen->post_type || false !== strpos( (string) $screen->id, self::PAGE ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=gw_glossary_dismiss_legacy' ), 'gw_glossary_dismiss_legacy' );
		echo '<div class="notice notice-info is-dismissible"><p><strong>' . esc_html__( 'Convert your glossary to Go Wave Glossary\'s own format', 'glossary-gowave' ) . '</strong> '
			. esc_html__( 'Your entries still use CM Tooltip Glossary\'s names. Converting is reversible and keeps every entry in place.', 'glossary-gowave' ) . '</p><p>'
			. '<a class="button button-primary" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the conversion screen', 'glossary-gowave' ) . '</a> '
			. '<a class="button" href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Not now', 'glossary-gowave' ) . '</a></p></div>';
	}

	public static function handle_dismiss(): void {
		self::authorize( 'gw_glossary_dismiss_legacy', false );
		update_user_meta( get_current_user_id(), self::DISMISS_KEY, 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/** POST-only (except the GET dismiss link), capability and nonce. */
	private static function authorize( string $action, bool $post_only = true ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'glossary-gowave' ), '', array( 'response' => 403 ) );
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( $post_only && 'post' !== $method ) {
			wp_die( esc_html__( 'Invalid request.', 'glossary-gowave' ), '', array( 'response' => 405 ) );
		}
		check_admin_referer( $action );
	}

	public static function handle_convert(): void {
		self::authorize( 'gw_glossary_convert' );
		if ( empty( $_POST['gw_backup_confirmed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in authorize().
			self::redirect( array( 'gw_error' => 'gw_glossary_no_backup' ) );
		}
		self::finish( GW_Glossary_Migration::convert(), 'convert' );
	}

	public static function handle_revert(): void {
		self::authorize( 'gw_glossary_revert' );
		if ( empty( $_POST['gw_revert_confirmed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in authorize().
			self::redirect( array( 'gw_error' => 'gw_glossary_no_confirm' ) );
		}
		self::finish( GW_Glossary_Migration::revert(), 'revert' );
	}

	private static function finish( $result, string $op ): void {
		if ( is_wp_error( $result ) ) {
			self::redirect( array( 'gw_error' => $result->get_error_code() ) );
		}
		self::redirect( array( 'gw_result' => array_merge( array( 'op' => $op ), array_intersect_key( $result, array_flip( self::COUNTS ) ) ) ) );
	}

	/** Redirects to the screen of the CURRENT mode (it changes after a successful run). */
	private static function redirect( array $args ): void {
		wp_safe_redirect( add_query_arg( $args, self::url() ) );
		exit;
	}

	private static function error_message( string $code ): string {
		$map = array(
			'gw_glossary_cm_active'  => __( 'Deactivate CM Tooltip Glossary before converting.', 'glossary-gowave' ),
			'gw_glossary_forbidden'  => __( 'You are not allowed to convert the glossary.', 'glossary-gowave' ),
			'gw_glossary_no_backup'  => __( 'Please confirm that you have a backup before converting.', 'glossary-gowave' ),
			'gw_glossary_no_confirm' => __( 'Please tick the confirmation box to return entries to CM Tooltip.', 'glossary-gowave' ),
			// A stale form submitted after the run already happened (second tab, back button).
			'gw_glossary_already_native' => __( 'The glossary is already converted. Nothing was changed.', 'glossary-gowave' ),
			'gw_glossary_already_legacy' => __( 'The entries already use CM Tooltip\'s format. Nothing was changed.', 'glossary-gowave' ),
		);
		return $map[ $code ] ?? __( 'The conversion could not be completed.', 'glossary-gowave' );
	}

	private static function entry_count(): int {
		$counts = (array) wp_count_posts( GW_Glossary_Names::post_type() );
		$total  = 0;
		foreach ( array( 'publish', 'draft', 'pending', 'private', 'future' ) as $status ) {
			$total += (int) ( $counts[ $status ] ?? 0 );
		}
		return $total;
	}

	private static function term_count( string $taxonomy ): int {
		$n = wp_count_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		return is_wp_error( $n ) ? 0 : (int) $n;
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'glossary-gowave' ), '', array( 'response' => 403 ) );
		}
		$legacy = 'legacy' === GW_Glossary_Names::mode();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only display of redirect args.
		$raw    = isset( $_GET['gw_result'] ) ? map_deep( wp_unslash( $_GET['gw_result'] ), 'sanitize_text_field' ) : null;
		$result = self::parse_result( $raw );
		$op     = ( is_array( $raw ) && isset( $raw['op'] ) && is_string( $raw['op'] ) ) ? sanitize_key( $raw['op'] ) : '';
		$error  = isset( $_GET['gw_error'] ) ? sanitize_key( wp_unslash( $_GET['gw_error'] ) ) : '';
		// phpcs:enable

		echo '<div class="wrap"><h1>' . esc_html__( 'Convert glossary', 'glossary-gowave' ) . '</h1>';
		if ( $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( self::error_message( $error ) ) . '</p></div>';
		}
		if ( $result ) {
			self::render_result( $result, 'revert' === $op );
		}

		if ( $legacy ) {
			self::render_convert();
		} else {
			self::render_revert();
		}
		echo '</div>';
	}

	private static function render_result( array $r, bool $reverted ): void {
		$line = sprintf(
			/* translators: 1: entries, 2: terms, 3: meta values, 4: menu items */
			__( '%1$d entries, %2$d categories and tags, %3$d synonym and abbreviation values and %4$d menu items were updated.', 'glossary-gowave' ),
			$r['posts'],
			$r['terms'],
			$r['meta'],
			$r['menu']
		);
		echo '<div class="notice notice-success"><p><strong>' . esc_html( $reverted ? __( 'Entries returned to CM Tooltip.', 'glossary-gowave' ) : __( 'Glossary converted.', 'glossary-gowave' ) ) . '</strong> ' . esc_html( $line ) . '</p>'
			. '<p>' . esc_html__( 'Menu items that point at glossary entries or categories were updated automatically.', 'glossary-gowave' ) . '</p>';
		if ( defined( 'WPSEO_VERSION' ) ) {
			echo '<p>' . esc_html__( 'Yoast SEO still stores the old content type name for each entry. Run Yoast SEO > Tools > "Optimize SEO data" to regenerate it.', 'glossary-gowave' ) . '</p>';
		}
		echo '</div>';
	}

	private static function render_convert(): void {
		$cm_active = function_exists( 'gw_glossary_cm_active' ) && gw_glossary_cm_active();
		$pages     = GW_Glossary_Migration::shortcode_pages();

		echo '<p>' . esc_html__( 'Convert your entries from CM Tooltip Glossary\'s format to Go Wave Glossary\'s own. Nothing is deleted and you can return to CM Tooltip at any time.', 'glossary-gowave' ) . '</p>';
		echo '<h2>' . esc_html__( 'What will be converted', 'glossary-gowave' ) . '</h2><ul class="ul-disc">';
		/* translators: %d: number */
		echo '<li>' . esc_html( sprintf( __( 'Entries: %d', 'glossary-gowave' ), self::entry_count() ) ) . '</li>';
		/* translators: %d: number */
		echo '<li>' . esc_html( sprintf( __( 'Categories: %d', 'glossary-gowave' ), self::term_count( GW_Glossary_Names::tax_category() ) ) ) . '</li>';
		/* translators: %d: number */
		echo '<li>' . esc_html( sprintf( __( 'Tags: %d', 'glossary-gowave' ), self::term_count( GW_Glossary_Names::tax_tag() ) ) ) . '</li></ul>';

		if ( $cm_active ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Deactivate CM Tooltip Glossary before converting.', 'glossary-gowave' ) . '</p></div>';
		}

		echo '<h2>' . esc_html__( 'Before you start', 'glossary-gowave' ) . '</h2><ol>';
		foreach ( self::manual_steps() as $step ) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}
		echo '</ol>';

		echo '<h2>' . esc_html__( 'Pages using glossary shortcodes', 'glossary-gowave' ) . '</h2>';
		if ( $pages ) {
			echo '<p>' . esc_html__( 'These shortcodes keep working after conversion, as aliases.', 'glossary-gowave' ) . '</p><ul class="ul-disc">';
			foreach ( $pages as $id ) {
				$link = get_edit_post_link( $id );
				echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( get_the_title( $id ) ) . '</a>' : esc_html( get_the_title( $id ) ) ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No page uses glossary shortcodes.', 'glossary-gowave' ) . '</p>';
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="gw_glossary_convert" />';
		wp_nonce_field( 'gw_glossary_convert' );
		echo '<p><label><input type="checkbox" name="gw_backup_confirmed" value="1" required' . disabled( $cm_active, true, false ) . ' /> '
			. esc_html__( 'I have a backup of my site.', 'glossary-gowave' ) . '</label></p>';
		echo '<p><button type="submit" class="button button-primary"' . disabled( $cm_active, true, false ) . '>' . esc_html__( 'Convert glossary', 'glossary-gowave' ) . '</button></p></form>';
	}

	private static function render_revert(): void {
		if ( ! get_option( GW_Glossary_Migration::OPTION ) ) {
			echo '<p>' . esc_html__( 'This glossary already uses Go Wave Glossary\'s own format. There is nothing to convert.', 'glossary-gowave' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html__( 'Your glossary uses Go Wave Glossary\'s own format. If you want to go back to CM Tooltip Glossary, you can return the entries.', 'glossary-gowave' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="gw_glossary_revert" />';
		wp_nonce_field( 'gw_glossary_revert' );
		echo '<p><label><input type="checkbox" name="gw_revert_confirmed" value="1" required /> '
			. esc_html__( 'I understand that entries will go back to CM Tooltip\'s format.', 'glossary-gowave' ) . '</label></p>';
		echo '<p><button type="submit" class="button">' . esc_html__( 'Return entries to CM Tooltip', 'glossary-gowave' ) . '</button></p></form>';
	}
}
