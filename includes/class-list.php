<?php
defined( 'ABSPATH' ) || exit;

/** Helpers for comma-separated lists (synonyms, abbreviations). */
final class GW_Glossary_List {
	/** @return list<string> */
	public static function split( string $raw ): array {
		$items = array_map( 'trim', explode( ',', $raw ) );
		$items = array_filter( $items, static fn( $i ) => '' !== $i );
		return array_values( array_unique( $items ) );
	}

	public static function normalize( string $raw ): string {
		return implode( ', ', self::split( $raw ) );
	}
}
