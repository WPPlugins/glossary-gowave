<?php
defined( 'ABSPATH' ) || exit;

/**
 * Turns glossary phrases found in HTML text into links. Pure PHP: no WordPress calls.
 *
 * Entry shape: array{id:int,title?:string,url:string,tip:string,thumb?:string,phrases:list<array{text:string,is_title:bool}>}
 */
final class GW_Glossary_Linker {
	/** Comment markers that wrap a zone where nothing is linked (see the no-tooltips shortcode). */
	public const SKIP_OPEN  = '<!--gw-no-tooltips-->';
	public const SKIP_CLOSE = '<!--/gw-no-tooltips-->';
	private const SKIP_TAGS = array( 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'code', 'pre', 'button', 'figcaption', 'select', 'option', 'label', 'svg', 'noscript', 'summary' );
	/** Elements whose content is raw text: never parsed, never linked. */
	private const RAW_TAGS = array( 'script', 'style', 'textarea' );
	/** A comment, or a tag whose quoted attribute values may contain '>' or '<'. */
	private const TOKEN = '/<!--.*?-->|<\\/?[a-zA-Z][^>"\']*(?:(?:"[^"]*"|\'[^\']*\')[^>"\']*)*>/s';
	private const APOS      = "(?:'|\u{2019}|&\#8217;|&rsquo;|&\#039;|&\#39;|&apos;)";
	private const SPACE     = "(?:\\s|\u{00A0}|&nbsp;|&\#160;)+";
	private const AMP       = '(?:&amp;|&\#0?38;|&)';
	private const QUOTE     = "(?:\"|\u{201C}|\u{201D}|\u{201E}|&quot;|&\#0?34;|&\#822[01];|&[lr]dquo;)";

	/** @var array<string, array> key => entry */
	private array $by_key = array();
	/** @var array<string, list<array{len:int,key:string,re:string}>> first word => candidates, longest first */
	private array $candidates = array();
	private int $linked       = 0;

	public function __construct( array $entries ) {
		$rank = array(); // key => [is_title ? 0 : 1, id]
		foreach ( $entries as $entry ) {
			foreach ( $entry['phrases'] as $phrase ) {
				$text = self::clean_phrase( (string) $phrase['text'] );
				if ( '' === $text ) {
					continue;
				}
				$key  = self::key( $text );
				$prio = array( $phrase['is_title'] ? 0 : 1, (int) $entry['id'] );
				if ( isset( $rank[ $key ] ) ) {
					if ( $prio < $rank[ $key ] ) {
						$rank[ $key ]         = $prio;
						$this->by_key[ $key ] = $entry;
					}
					continue;
				}
				if ( ! preg_match( '/^[\p{L}\p{N}]+/u', $key, $first ) ) {
					continue;
				}
				$rank[ $key ]                       = $prio;
				$this->by_key[ $key ]               = $entry;
				$this->candidates[ $first[0] ][]    = array(
					'len' => mb_strlen( $key ),
					'key' => $key,
					're'  => '/\G' . self::pattern( $text ) . '(?![\p{L}\p{N}\p{M}])/iu',
				);
			}
		}
		foreach ( $this->candidates as &$list ) {
			usort( $list, static fn( $a, $b ) => $b['len'] <=> $a['len'] );
		}
	}

	public function link( string $html ): string {
		$this->linked = 0;
		if ( ! $this->candidates || '' === $html ) {
			return $html;
		}
		$done  = array();
		$depth = 0;
		$skip  = 0;
		$out   = '';
		$pos   = 0;
		$len   = strlen( $html );
		while ( $pos < $len ) {
			if ( 1 !== preg_match( self::TOKEN, $html, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
				$out .= $this->text( substr( $html, $pos ), $depth + $skip, $done );
				break;
			}
			list( $tag, $start ) = $m[0];
			$out .= $this->text( substr( $html, $pos, $start - $pos ), $depth + $skip, $done ) . $tag;
			$pos  = $start + strlen( $tag );
			if ( self::SKIP_OPEN === $tag ) {
				++$skip;
				continue;
			}
			if ( self::SKIP_CLOSE === $tag ) {
				$skip = max( 0, $skip - 1 );
				continue;
			}
			if ( str_starts_with( $tag, '<!--' ) || ! preg_match( '/^<(\/?)([a-z][a-z0-9-]*)/i', $tag, $t ) ) {
				continue;
			}
			$name = strtolower( $t[2] );
			if ( '' === $t[1] && in_array( $name, self::RAW_TAGS, true ) ) {
				// Raw text: copy everything up to the matching closing tag untouched.
				$close = stripos( $html, '</' . $name, $pos );
				$end   = false === $close ? $len : $close;
				$out  .= substr( $html, $pos, $end - $pos );
				$pos   = $end;
				continue;
			}
			if ( in_array( $name, self::SKIP_TAGS, true ) ) {
				$depth = max( 0, $depth + ( '/' === $t[1] ? -1 : 1 ) );
			}
		}
		return $out;
	}

	private function text( string $text, int $depth, array &$done ): string {
		return ( '' === $text || $depth > 0 ) ? $text : $this->link_text( self::nfc( $text ), $done );
	}

	/** Links phrases inside one text node. Returns the input unchanged on any regex failure. */
	private function link_text( string $text, array &$done ): string {
		if ( ! preg_match_all( '/(?<![\p{L}\p{N}&])(?<!&#)[\p{L}\p{N}]+/u', $text, $words, PREG_OFFSET_CAPTURE ) ) {
			return $text;
		}
		$out    = '';
		$cursor = 0;
		foreach ( $words[0] as list( $word, $offset ) ) {
			if ( $offset < $cursor ) {
				continue;
			}
			$list = $this->candidates[ mb_strtolower( $word, 'UTF-8' ) ] ?? null;
			if ( null === $list ) {
				continue;
			}
			foreach ( $list as $candidate ) {
				if ( 1 !== preg_match( $candidate['re'], $text, $hit, 0, $offset ) ) {
					continue;
				}
				$matched = $hit[0];
				$entry   = $this->by_key[ self::key( $matched ) ] ?? $this->by_key[ $candidate['key'] ];
				$out    .= substr( $text, $cursor, $offset - $cursor );
				if ( isset( $done[ $entry['id'] ] ) ) {
					$out .= $matched;
				} else {
					$done[ $entry['id'] ] = true;
					$this->linked++;
					$out .= self::anchor_html( $entry, $matched );
				}
				$cursor = $offset + strlen( $matched );
				break;
			}
		}
		return $out . substr( $text, $cursor );
	}

	/** The entry whose title or synonym matches $text (same normalisation as linking), or null. */
	public function find( string $text ): ?array {
		return $this->by_key[ self::key( self::clean_phrase( $text ) ) ] ?? null;
	}

	/** The tooltip anchor. $inner_html is inserted as given: callers pass escaped text. */
	public static function anchor_html( array $entry, string $inner_html ): string {
		$title = (string) ( $entry['title'] ?? '' );
		$thumb = (string) ( $entry['thumb'] ?? '' );
		return sprintf(
			'<a class="gw-gloss" href="%s"%s data-gw-tip="%s"%s>%s</a>',
			esc_url( $entry['url'] ),
			'' !== $title ? ' data-gw-title="' . esc_attr( $title ) . '"' : '',
			esc_attr( $entry['tip'] ),
			'' !== $thumb ? ' data-gw-thumb="' . esc_url( $thumb ) . '"' : '',
			$inner_html
		);
	}

	public function linked_count(): int {
		return $this->linked;
	}

	/** Composes decomposed accents (e.g. text pasted from macOS) so "e" + U+0300 matches "è". */
	private static function nfc( string $text ): string {
		if ( class_exists( 'Normalizer' ) && ! \Normalizer::isNormalized( $text, \Normalizer::FORM_C ) ) {
			$normalized = \Normalizer::normalize( $text, \Normalizer::FORM_C );
			return false === $normalized ? $text : $normalized;
		}
		return $text;
	}

	/** Entities decoded, accents composed, punctuation trimmed at both ends: «(DSM)» → «DSM». */
	private static function clean_phrase( string $text ): string {
		$text = self::nfc( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		return (string) preg_replace( '/^[\p{P}\s]+|[\p{P}\s]+$/u', '', $text );
	}

	/** Normalised lookup key: entities decoded, apostrophes, quotes and spaces unified, lowercase. */
	private static function key( string $text ): string {
		$text = self::nfc( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$text = str_replace( array( "\u{2019}", "\u{00A0}", "\u{201C}", "\u{201D}", "\u{201E}" ), array( "'", ' ', '"', '"', '"' ), $text );
		$text = preg_replace( '/\s+/u', ' ', trim( $text ) );
		return mb_strtolower( $text, 'UTF-8' );
	}

	private static function pattern( string $phrase ): string {
		$phrase = str_replace( array( "\u{2019}", "\u{201C}", "\u{201D}", "\u{201E}" ), array( "'", '"', '"', '"' ), html_entity_decode( $phrase, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$out    = '';
		foreach ( preg_split( "/(\\s+|'|&|\")/u", $phrase, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $part ) {
			if ( "'" === $part ) {
				$out .= self::APOS;
			} elseif ( '&' === $part ) {
				$out .= self::AMP;
			} elseif ( '"' === $part ) {
				$out .= self::QUOTE;
			} elseif ( preg_match( '/^\s+$/u', $part ) ) {
				$out .= self::SPACE;
			} else {
				$out .= preg_quote( $part, '/' );
			}
		}
		return $out;
	}
}
