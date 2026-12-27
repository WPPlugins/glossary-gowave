<?php
defined( 'ABSPATH' ) || exit;

// The conversion renames post types, taxonomies and meta in bulk, which the WordPress APIs cannot do,
// and clears the affected caches itself when it finishes (clean_caches()).
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * In-place, reversible converter between the CM Tooltip Glossary names
 * (legacy) and the plugin's own names (native).
 *
 * Posts and terms keep their IDs: only post_type and taxonomy change.
 * Synonym/abbreviation meta and Yoast title templates are copied, never
 * deleted, so the source data stays in place and revert is always possible.
 * Both directions act on ALL rows of the source names.
 */
final class GW_Glossary_Migration {
	public const OPTION = 'gw_glossary_converted';

	/** @return array{posts:int,terms:int,meta:int,menu:int,yoast:int}|WP_Error */
	public static function convert() {
		return self::run( GW_Glossary_Names::LEGACY, GW_Glossary_Names::NATIVE, 'native' );
	}

	/** @return array{posts:int,terms:int,meta:int,menu:int,yoast:int}|WP_Error */
	public static function revert() {
		return self::run( GW_Glossary_Names::NATIVE, GW_Glossary_Names::LEGACY, 'legacy' );
	}

	/** IDs of published posts and pages whose content contains a [glossary shortcode. */
	public static function shortcode_pages(): array {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( '[glossary' ) . '%';
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND post_content LIKE %s ORDER BY ID", $like ) );
		return array_map( 'intval', $ids );
	}

	/**
	 * Pure: the Yoast `wpseo_titles` entries to add so templates set for the
	 * $from names also apply to the $to names. Only new keys are returned; the
	 * caller merges them and never removes the source keys.
	 */
	public static function map_yoast_titles( array $titles, array $from, array $to ): array {
		$maintax_from = 'post_types-' . $from['post_type'] . '-maintax';
		$suffixes     = array(
			'-tax-' . $from['tax_category'] => '-tax-' . $to['tax_category'],
			'-tax-' . $from['tax_tag']      => '-tax-' . $to['tax_tag'],
			'-' . $from['post_type']        => '-' . $to['post_type'],
		);
		$taxonomies   = array(
			$from['tax_category'] => $to['tax_category'],
			$from['tax_tag']      => $to['tax_tag'],
		);
		$out = array();
		foreach ( $titles as $key => $value ) {
			$key = (string) $key;
			if ( $maintax_from === $key ) {
				$out[ 'post_types-' . $to['post_type'] . '-maintax' ] = ( is_string( $value ) && isset( $taxonomies[ $value ] ) ) ? $taxonomies[ $value ] : $value;
				continue;
			}
			foreach ( $suffixes as $old => $new ) {
				if ( strlen( $key ) > strlen( $old ) && substr( $key, -strlen( $old ) ) === $old ) {
					$out[ substr( $key, 0, -strlen( $old ) ) . $new ] = $value;
					break;
				}
			}
		}
		return $out;
	}

	/** @return array{posts:int,terms:int,meta:int,menu:int,yoast:int}|WP_Error */
	private static function run( array $from, array $to, string $mode ) {
		if ( function_exists( 'gw_glossary_cm_active' ) && gw_glossary_cm_active() ) {
			return new WP_Error( 'gw_glossary_cm_active', __( 'Deactivate CM Tooltip Glossary before converting.', 'glossary-gowave' ) );
		}
		if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'gw_glossary_forbidden', __( 'You are not allowed to convert the glossary.', 'glossary-gowave' ) );
		}
		if ( GW_Glossary_Names::mode() === $mode ) {
			// A stale form (second tab, back button) must not copy source meta over values edited since.
			return 'native' === $mode
				? new WP_Error( 'gw_glossary_already_native', __( 'The glossary is already converted. Nothing was changed.', 'glossary-gowave' ) )
				: new WP_Error( 'gw_glossary_already_legacy', __( 'The entries already use CM Tooltip\'s format. Nothing was changed.', 'glossary-gowave' ) );
		}
		global $wpdb;

		// Every step below is idempotent and the mode switches only at the end, so an
		// interrupted run stays in its source mode and the same button completes it.

		// Posts: collect IDs, then switch post_type in one statement. Revisions keep 'revision'.
		$post_ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $from['post_type'] ) ) );
		if ( $post_ids ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s", $to['post_type'], $from['post_type'] ) );
		}

		// Terms: switch taxonomy in place, term_id and term_taxonomy_id unchanged.
		$term_ids = array();
		foreach ( array( 'tax_category', 'tax_tag' ) as $tax ) {
			$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $from[ $tax ] ) ) );
			if ( $ids ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->term_taxonomy} SET taxonomy = %s WHERE taxonomy = %s", $to[ $tax ], $from[ $tax ] ) );
				$term_ids = array_merge( $term_ids, $ids );
			}
		}

		// Nav menu items store the object name in _menu_item_object; WP hides items whose type/taxonomy is unknown.
		$menu_ids = array();
		foreach ( array( 'post_type', 'tax_category', 'tax_tag' ) as $key ) {
			$ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object' AND meta_value = %s", $from[ $key ] ) ) );
			if ( $ids ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_key = '_menu_item_object' AND meta_value = %s", $to[ $key ], $from[ $key ] ) );
				$menu_ids = array_merge( $menu_ids, $ids );
			}
		}
		$menu_ids = array_values( array_unique( $menu_ids ) );

		// Yoast indexables key rows by object_sub_type; follow the rename (permalinks stay: URLs do not change).
		$yoast = self::sync_yoast_indexables( $from, $to );

		// Meta: copy source -> target on every post of the target type; source never deleted.
		$meta = 0;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.post_id, pm.meta_key, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = %s AND pm.meta_key IN (%s, %s) ORDER BY pm.meta_id",
				$to['post_type'],
				$from['meta_synonyms'],
				$from['meta_abbreviations']
			)
		);
		$map  = array(
			$from['meta_synonyms']      => $to['meta_synonyms'],
			$from['meta_abbreviations'] => $to['meta_abbreviations'],
		);
		foreach ( $rows as $row ) {
			if ( update_post_meta( (int) $row->post_id, $map[ $row->meta_key ], wp_slash( maybe_unserialize( $row->meta_value ) ) ) ) {
				$meta++;
			}
		}

		// Yoast title templates: add the target keys, keep the source ones.
		$titles = get_option( 'wpseo_titles' );
		if ( is_array( $titles ) ) {
			$add = self::map_yoast_titles( $titles, $from, $to );
			if ( $add && array_diff_assoc( $add, array_intersect_key( $titles, $add ) ) ) {
				update_option( 'wpseo_titles', array_merge( $titles, $add ) );
			}
		}

		// Done: switch mode last; the rest of this request must see the new names.
		GW_Glossary_Names::set_mode( $mode );
		self::reregister( $from, $to );
		// Every row of the target names, including those an interrupted earlier run moved.
		self::clean_caches( self::ids( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $to['post_type'] ), self::ids( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy IN (%s, %s)", $to['tax_category'], $to['tax_tag'] ), $from, $to );
		foreach ( self::ids( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object' AND meta_value IN (%s, %s, %s)", $to['post_type'], $to['tax_category'], $to['tax_tag'] ) as $id ) {
			clean_post_cache( $id ); // Also drops the item's post_meta cache.
		}
		wp_cache_set_posts_last_changed();

		if ( class_exists( 'GW_Glossary_Dictionary' ) ) {
			GW_Glossary_Dictionary::invalidate();
		}
		flush_rewrite_rules( false );
		self::record( $mode, $to );

		return array(
			'posts' => count( $post_ids ),
			'terms' => count( $term_ids ),
			'meta'  => $meta,
			'menu'  => count( $menu_ids ),
			'yoast' => $yoast,
		);
	}

	/**
	 * Renames object_sub_type on Yoast's indexable rows (posts, terms, post type
	 * archives) and drops Yoast's cache. `wp yoast index` cannot do this on
	 * non-production sites. Returns the number of rows changed; 0 without Yoast.
	 */
	private static function sync_yoast_indexables( array $from, array $to ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'yoast_indexable';
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			return 0;
		}
		$changes = array(
			array( 'post', $from['post_type'], $to['post_type'] ),
			array( 'post-type-archive', $from['post_type'], $to['post_type'] ),
			array( 'term', $from['tax_category'], $to['tax_category'] ),
			array( 'term', $from['tax_tag'], $to['tax_tag'] ),
		);
		$count   = 0;
		foreach ( $changes as list( $object_type, $old, $new ) ) {
			$done = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET object_sub_type = %s WHERE object_type = %s AND object_sub_type = %s', $table, $new, $object_type, $old ) );
			$count += is_int( $done ) ? $done : 0;
		}
		if ( $count && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( 'yoast-seo' );
		}
		return $count;
	}

	/** @return int[] */
	private static function ids( string $sql, string ...$args ): array {
		global $wpdb;
		return array_values( array_unique( array_map( 'intval', $wpdb->get_col( $wpdb->prepare( $sql, ...$args ) ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed queries built in run().
	}

	/** Swaps the registered content type and taxonomies for the current request. */
	private static function reregister( array $from, array $to ): void {
		foreach ( array( $from['tax_category'], $from['tax_tag'] ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				unregister_taxonomy( $tax );
			}
		}
		if ( post_type_exists( $from['post_type'] ) ) {
			unregister_post_type( $from['post_type'] );
		}
		if ( class_exists( 'GW_Glossary_Content_Types' ) && did_action( 'init' ) && ! post_type_exists( $to['post_type'] ) ) {
			GW_Glossary_Content_Types::register();
		}
	}

	private static function clean_caches( array $post_ids, array $term_ids, array $from, array $to ): void {
		foreach ( $post_ids as $id ) {
			wp_cache_delete( $id, 'posts' );
			foreach ( array( 'tax_category', 'tax_tag' ) as $tax ) {
				wp_cache_delete( $id, $from[ $tax ] . '_relationships' );
				wp_cache_delete( $id, $to[ $tax ] . '_relationships' );
			}
			clean_post_cache( $id );
		}
		if ( $term_ids ) {
			foreach ( array( 'tax_category', 'tax_tag' ) as $tax ) {
				clean_term_cache( $term_ids, $from[ $tax ] );
				clean_term_cache( $term_ids, $to[ $tax ] );
			}
		}
	}

	/**
	 * Converted: list every row now under the native names, read from the DB so the
	 * list is complete even after an interrupted earlier run. Reverted: nothing is
	 * converted any more.
	 */
	private static function record( string $mode, array $to ): void {
		if ( 'legacy' === $mode ) {
			delete_option( self::OPTION );
			return;
		}
		global $wpdb;
		$posts = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID", $to['post_type'] ) ) );
		$terms = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy IN (%s, %s) ORDER BY term_id", $to['tax_category'], $to['tax_tag'] ) ) );
		$prev  = get_option( self::OPTION );
		if ( is_array( $prev ) && ( $prev['posts'] ?? null ) === $posts && ( $prev['terms'] ?? null ) === $terms ) {
			return; // Nothing new: keep the original timestamp.
		}
		update_option( self::OPTION, array( 'posts' => $posts, 'terms' => $terms, 'at' => time() ), false );
	}
}
