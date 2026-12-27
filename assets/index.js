( function () {
	'use strict';
	// Letters that do not decompose into base letter + accent (same list as the PHP index).
	var EXTRA = { '\u0152': 'OE', '\u0153': 'oe', '\u00C6': 'AE', '\u00E6': 'ae', '\u0141': 'L', '\u0142': 'l', '\u00DF': 'ss', '\u00D8': 'O', '\u00F8': 'o', '\u0110': 'D', '\u0111': 'd', '\u00D0': 'D', '\u00F0': 'd', '\u00DE': 'TH', '\u00FE': 'th', '\u0131': 'i' };
	function fold( s ) {
		return s.replace( /[\u0152\u0153\u00C6\u00E6\u0141\u0142\u00DF\u00D8\u00F8\u0110\u0111\u00D0\u00F0\u00DE\u00FE\u0131]/g, function ( c ) { return EXTRA[ c ]; } ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	}
	// Height of whatever the theme keeps fixed at the top (admin bar, sticky header).
	function headerOffset() {
		// Probe the top of the viewport for fixed bars (admin bar, sticky site header, cookie bars).
		var bottom = 0;
		var limit = Math.min( 300, window.innerHeight * 0.4 );
		for ( var y = 2; y < limit; y += 16 ) {
			document.elementsFromPoint( window.innerWidth / 2, y ).forEach( function ( el ) {
				for ( var n = el; n && n !== document.body; n = n.parentElement ) {
					if ( window.getComputedStyle( n ).position === 'fixed' ) {
						var r = n.getBoundingClientRect();
						if ( r.top < limit && r.height < window.innerHeight * 0.4 ) { bottom = Math.max( bottom, r.bottom ); }
						break;
					}
				}
			} );
		}
		return bottom;
	}
	document.querySelectorAll( '[data-gw-glossary]' ).forEach( function ( root ) {
		var input = root.querySelector( '[data-gw-search-input]' );
		var items = Array.prototype.slice.call( root.querySelectorAll( 'li[data-gw-search]' ) );
		var sections = root.querySelectorAll( '[data-gw-section]' );
		var empty = root.querySelector( '[data-gw-empty]' );
		items.forEach( function ( li ) { li._gw = fold( li.getAttribute( 'data-gw-search' ) ); } );

		function filter() {
			var words = fold( input.value ).split( /\s+/ ).filter( Boolean );
			var shown = 0;
			items.forEach( function ( li ) {
				var ok = words.every( function ( w ) { return li._gw.indexOf( w ) !== -1; } );
				li.hidden = ! ok;
				if ( ok ) { shown++; }
			} );
			sections.forEach( function ( sec ) {
				var visible = sec.querySelector( 'li:not([hidden])' ) !== null;
				sec.hidden = ! visible;
				var link = root.querySelector( '[data-gw-letter="' + sec.getAttribute( 'data-gw-section' ) + '"]' );
				if ( link ) { link.hidden = ! visible; }
			} );
			if ( empty ) { empty.hidden = shown > 0; }
		}
		if ( input ) { input.addEventListener( 'input', filter ); }

		function jump( target ) {
			var top = target.getBoundingClientRect().top + window.scrollY - headerOffset() - 12;
			window.scrollTo( 0, Math.max( 0, top ) );
		}
		// Capture phase on the wrapper runs before the theme's own anchor handlers,
		// which scroll without accounting for the fixed header.
		root.addEventListener(
			'click',
			function ( e ) {
				var link = e.target.closest ? e.target.closest( '[data-gw-letter]' ) : null;
				if ( ! link || ! root.contains( link ) ) { return; }
				var target = root.querySelector( '[data-gw-section="' + link.getAttribute( 'data-gw-letter' ) + '"]' );
				if ( ! target ) { return; }
				e.preventDefault();
				e.stopPropagation();
				jump( target );
				if ( window.history.replaceState ) { window.history.replaceState( null, '', link.getAttribute( 'href' ) ); }
			},
			true
		);

		var letter = new URLSearchParams( window.location.search ).get( 'letter' );
		if ( letter && /^[a-z#]$/i.test( letter ) ) {
			var target = root.querySelector( '[data-gw-section="' + ( letter === '#' ? '#' : letter.toUpperCase() ) + '"]' );
			if ( target ) { window.addEventListener( 'load', function () { jump( target ); } ); }
		}
	} );
} )();
