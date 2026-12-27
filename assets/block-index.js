( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var data = window.gwGlossaryBlock || { categories: [] };
	var categories = data.categories || [];

	var yesNo = [
		{ label: __( 'Follow the Appearance settings', 'glossary-gowave' ), value: '' },
		{ label: __( 'Show', 'glossary-gowave' ), value: 'yes' },
		{ label: __( 'Hide', 'glossary-gowave' ), value: 'no' }
	];

	function edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var controls = [
			el( wp.components.SelectControl, {
				key: 'search',
				label: __( 'Search', 'glossary-gowave' ),
				value: attributes.search,
				options: yesNo,
				onChange: function ( value ) { setAttributes( { search: value } ); }
			} ),
			el( wp.components.SelectControl, {
				key: 'count',
				label: __( 'Count', 'glossary-gowave' ),
				value: attributes.count,
				options: yesNo,
				onChange: function ( value ) { setAttributes( { count: value } ); }
			} )
		];

		if ( categories.length ) {
			var options = [ { label: __( 'All categories', 'glossary-gowave' ), value: '' } ];
			categories.forEach( function ( cat ) {
				options.push( { label: cat.name, value: cat.slug } );
			} );
			controls.push( el( wp.components.SelectControl, {
				key: 'category',
				label: __( 'Category', 'glossary-gowave' ),
				value: attributes.category,
				options: options,
				onChange: function ( value ) { setAttributes( { category: value } ); }
			} ) );
		}

		return el(
			'div',
			wp.blockEditor.useBlockProps( { style: { pointerEvents: 'none' } } ),
			el(
				wp.blockEditor.InspectorControls,
				null,
				el( wp.components.PanelBody, { title: __( 'Glossary index', 'glossary-gowave' ) }, controls )
			),
			el( wp.serverSideRender, { block: 'gw-glossary/index', attributes: attributes } )
		);
	}

	wp.blocks.registerBlockType( 'gw-glossary/index', {
		edit: edit,
		save: function () { return null; }
	} );
}( window.wp ) );
