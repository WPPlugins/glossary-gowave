<?php
defined( 'ABSPATH' ) || exit;

/** Alphabetical grouping for the glossary index. Pure PHP. */
final class GW_Glossary_Index {
	public const LETTERS = array( 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z' );

	private const FOLD = array(
		'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
		'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
		'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ý' => 'Y',
		'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
		'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
		'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
	);

	/** Letters that do not decompose into base letter + accent. */
	private const EXTRA = array(
		'Œ' => 'OE', 'œ' => 'oe', 'Æ' => 'AE', 'æ' => 'ae', 'Ł' => 'L', 'ł' => 'l', 'ß' => 'ss', 'Ø' => 'O', 'ø' => 'o',
		'Đ' => 'D', 'đ' => 'd', 'Ð' => 'D', 'ð' => 'd', 'Þ' => 'TH', 'þ' => 'th', 'ı' => 'i',
	);

	public static function sort_key( string $title ): string {
		$title = strtr( trim( $title ), self::EXTRA );
		if ( class_exists( 'Normalizer' ) ) {
			$decomposed = \Normalizer::normalize( $title, \Normalizer::FORM_D );
			if ( false !== $decomposed ) {
				$title = (string) preg_replace( '/\p{Mn}+/u', '', $decomposed );
			}
		}
		return mb_strtolower( strtr( $title, self::FOLD ), 'UTF-8' );
	}

	public static function letter_for( string $title ): string {
		$first = strtoupper( substr( self::sort_key( $title ), 0, 1 ) );
		return in_array( $first, self::LETTERS, true ) ? $first : '#';
	}

	/** One <li> of the index. The image is drawn only when the item has a non-empty 'thumb' URL. Needs the WordPress escaping functions. */
	public static function row_html( array $item ): string {
		$thumb = (string) ( $item['thumb'] ?? '' );
		$img   = '' !== $thumb ? '<img class="gw-glossary__thumb" src="' . esc_url( $thumb ) . '" alt="" width="40" height="40" loading="lazy" decoding="async">' : '';
		return '<li' . ( '' !== $thumb ? ' class="gw-glossary__item--thumb"' : '' ) . ' data-gw-search="' . esc_attr( $item['search'] ) . '">' . $img
			. '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a>'
			. ( '' !== $item['excerpt'] ? '<p>' . esc_html( $item['excerpt'] ) . '</p>' : '' ) . '</li>';
	}

	/** @return array<string, list<array>> */
	public static function group( array $items ): array {
		usort(
			$items,
			static fn( $a, $b ) => array( self::sort_key( $a['title'] ), $a['title'] ) <=> array( self::sort_key( $b['title'] ), $b['title'] )
		);
		$groups = array();
		foreach ( $items as $item ) {
			$groups[ self::letter_for( $item['title'] ) ][] = $item;
		}
		$ordered = array();
		foreach ( array_merge( array( '#' ), self::LETTERS ) as $letter ) {
			if ( isset( $groups[ $letter ] ) ) {
				$ordered[ $letter ] = $groups[ $letter ];
			}
		}
		return $ordered;
	}
}
