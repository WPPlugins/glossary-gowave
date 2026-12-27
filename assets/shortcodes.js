/* Go Wave Glossary: Shortcodes page. Plain JS, no dependencies. */
( function () {
	'use strict';

	var i18n = window.gwGlossaryShortcodes || { copied: 'Copied', copy: 'Copy', placeholder: 'text' };

	/** Values go into a shortcode attribute or body: quotes and square brackets would break it. */
	function clean( value ) {
		return String( value || '' ).replace( /["\[\]]/g, '' ).replace( /\s+/g, ' ' ).trim();
	}

	function field( card, name ) {
		return card.querySelector( '[data-gw-field="' + name + '"]' );
	}

	function value( card, name ) {
		var el = field( card, name );
		return el ? clean( el.value ) : '';
	}

	var builders = {
		index: function ( card ) {
			var out = '[gw_glossary';
			[ 'search', 'count', 'category' ].forEach( function ( name ) {
				var v = value( card, name );
				if ( v ) {
					out += ' ' + name + '="' + v + '"';
				}
			} );
			return out + ']';
		},
		term: function ( card ) {
			var entry = value( card, 'entry' );
			var text = value( card, 'text' ) || i18n.placeholder;
			return '[gw_glossary_term' + ( entry ? ' entry="' + entry + '"' : '' ) + ']' + text + '[/gw_glossary_term]';
		}
	};

	function rebuild( card ) {
		var build = builders[ card.getAttribute( 'data-gw-card' ) ];
		var output = card.querySelector( '[data-gw-output]' );
		if ( build && output ) {
			output.value = build( card );
		}
	}

	function copy( button ) {
		var output = button.parentNode.querySelector( '[data-gw-output]' );
		if ( ! output ) {
			return;
		}
		var done = function () {
			button.textContent = i18n.copied;
			window.setTimeout( function () {
				button.textContent = i18n.copy;
			}, 1500 );
		};
		var fallback = function () {
			output.focus();
			output.select();
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( output.value ).then( done, fallback );
		} else {
			fallback();
		}
	}

	document.querySelectorAll( '.gw-shortcodes__card' ).forEach( function ( card ) {
		[ 'input', 'change' ].forEach( function ( type ) {
			card.addEventListener( type, function () {
				rebuild( card );
			} );
		} );
		rebuild( card );
	} );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-gw-copy]' ) : null;
		if ( button ) {
			copy( button );
		}
	} );
} )();
