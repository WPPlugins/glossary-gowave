( function () {
	'use strict';
	var links = document.querySelectorAll( 'a.gw-gloss[data-gw-tip]' );
	if ( ! links.length ) { return; }
	var cfg = window.gwGlossaryTooltip || { readMore: 'Read the entry →' };
	var tip = document.createElement( 'div' );
	tip.className = 'gw-tip';
	tip.id = 'gw-tip';
	tip.setAttribute( 'role', 'tooltip' );
	tip.hidden = true;
	var head = document.createElement( 'div' );
	head.className = 'gw-tip__head';
	// Built with DOM calls only: the image address is never parsed as HTML.
	var img = document.createElement( 'img' );
	img.className = 'gw-tip__thumb';
	img.alt = '';
	img.width = 32;
	img.height = 32;
	img.hidden = true;
	var title = document.createElement( 'strong' );
	title.className = 'gw-tip__title';
	head.appendChild( img );
	head.appendChild( title );
	var text = document.createElement( 'div' );
	var more = document.createElement( 'a' );
	more.className = 'gw-tip__more';
	more.textContent = cfg.readMore;
	// The linked word already leads to the entry: keep the tooltip free of focusable content.
	more.setAttribute( 'tabindex', '-1' );
	more.setAttribute( 'aria-hidden', 'true' );
	tip.appendChild( head );
	tip.appendChild( text );
	tip.appendChild( more );
	document.body.appendChild( tip );

	var current = null, hideTimer = null, lastPointer = 'mouse', lastDown = 0;
	var recentTouch = function () { return lastPointer === 'touch' && Date.now() - lastDown < 800; };

	function place( link ) {
		var r = link.getBoundingClientRect();
		var w = tip.offsetWidth;
		var left = Math.max( 8, Math.min( r.left + window.scrollX, window.scrollX + document.documentElement.clientWidth - w - 8 ) );
		tip.style.left = left + 'px';
		var top = r.bottom + window.scrollY + 8;
		tip.style.top = top + 'px';
		var th = tip.offsetHeight;
		if ( r.bottom + th + 16 > window.innerHeight && r.top > th + 16 ) {
			tip.style.top = ( r.top + window.scrollY - th - 8 ) + 'px';
		}
	}
	function show( link ) {
		clearTimeout( hideTimer );
		if ( current && current !== link ) { current.removeAttribute( 'aria-describedby' ); }
		current = link;
		title.textContent = link.getAttribute( 'data-gw-title' ) || '';
		title.hidden = ! title.textContent;
		var thumb = link.getAttribute( 'data-gw-thumb' ) || '';
		if ( thumb ) { img.src = thumb; } else { img.removeAttribute( 'src' ); }
		img.hidden = ! thumb;
		head.hidden = title.hidden && img.hidden;
		text.textContent = link.getAttribute( 'data-gw-tip' );
		more.href = link.href;
		tip.hidden = false;
		link.setAttribute( 'aria-describedby', 'gw-tip' );
		place( link );
	}
	function hide() {
		tip.hidden = true;
		if ( current ) { current.removeAttribute( 'aria-describedby' ); }
		current = null;
	}
	function hideSoon() { clearTimeout( hideTimer ); hideTimer = setTimeout( hide, 150 ); }

	links.forEach( function ( link ) {
		link.addEventListener( 'mouseenter', function () { if ( lastPointer !== 'touch' ) { show( link ); } } );
		link.addEventListener( 'mouseleave', hideSoon );
		// Android focuses a link on tap before the click: let the click decide instead.
		link.addEventListener( 'focus', function () { if ( ! recentTouch() ) { show( link ); } } );
		link.addEventListener( 'blur', hideSoon );
		link.addEventListener( 'click', function ( e ) {
			if ( lastPointer === 'touch' && current !== link ) {
				e.preventDefault();
				show( link );
			}
		} );
	} );
	tip.addEventListener( 'mouseenter', function () { clearTimeout( hideTimer ); } );
	tip.addEventListener( 'mouseleave', hideSoon );
	document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { hide(); } } );
	document.addEventListener( 'pointerdown', function ( e ) {
		lastPointer = e.pointerType;
		lastDown = Date.now();
		if ( current && ! tip.contains( e.target ) && e.target !== current && ! current.contains( e.target ) ) { hide(); }
	} );
	window.addEventListener( 'resize', function () { if ( current ) { place( current ); } } );
} )();
