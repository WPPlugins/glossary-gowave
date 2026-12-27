jQuery( function ( $ ) {
	'use strict';
	var cfg = window.gwGlossaryAdmin;
	var root = document.documentElement;

	function cssValue( f, el, value ) {
		if ( f.type === 'bool' ) { return f.css[ el.checked ? 1 : 0 ]; }
		if ( f.type === 'choice' ) { return f.css[ value ]; }
		if ( f.type === 'int' ) { return value + f.unit; }
		return value;
	}
	function apply( el, value ) {
		var key = el.getAttribute( 'data-gw-field' );
		var f = cfg.fields[ key ];
		if ( value === undefined ) { value = el.value; }
		if ( f.var && f.type === 'color' && ! value ) { root.style.setProperty( f.var, 'initial' ); } // Empty: 'initial' beats the saved value in the inline stylesheet, so var(--x, fallback) uses the theme fallback.
		else if ( f.var ) { root.style.setProperty( f.var, cssValue( f, el, value ) ); }
		if ( f.type === 'int' ) { $( el ).siblings( 'output' ).text( value + ' ' + f.unit ); }
		if ( key === 'read_more' ) { $( '[data-gw-preview-more]' ).text( value.trim() || cfg.readMore ); }
		if ( key === 'search' || key === 'count' ) { $( '[data-gw-preview="' + key + '"]' ).toggle( el.checked ); }
		if ( key === 'autolink' ) { $( '.gw-preview__article' ).css( 'opacity', el.checked ? 1 : 0.45 ); }
	}

	$( '.gw-color' ).wpColorPicker( {
		change: function ( e, ui ) { apply( e.target, ui.color.toString() ); },
		clear: function ( e ) { var input = $( e.target ).closest( '.wp-picker-container' ).find( '.gw-color' )[ 0 ]; apply( input, input.getAttribute( 'data-default-color' ) ); }
	} );
	$( '[data-gw-field]' ).not( '.gw-color' ).on( 'input change', function () { apply( this ); } ).each( function () { apply( this ); } );
	$( '[data-gw-reset]' ).on( 'click', function ( e ) { if ( ! window.confirm( cfg.reset ) ) { e.preventDefault(); } } );
	$( '.gw-settings__preview a' ).on( 'click', function ( e ) { e.preventDefault(); } );
} );
