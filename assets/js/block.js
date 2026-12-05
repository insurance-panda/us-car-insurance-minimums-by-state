( function ( blocks, element, components, blockEditor, ServerSideRender, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var domain = 'insurance-panda-car-insurance-minimums-by-state';

	blocks.registerBlockType( 'uscim/minimums', {
		title: __( 'State Car Insurance Minimums', domain ),
		category: 'widgets',
		icon: 'shield',
		edit: function ( props ) {
			var attrs = props.attributes;
			var controls = [
				el( components.SelectControl, {
					key: 'display',
					label: __( 'Show', domain ),
					value: attrs.display,
					options: [
						{ label: __( 'All states (table)', domain ), value: 'table' },
						{ label: __( 'One state (card)', domain ), value: 'card' },
					],
					onChange: function ( value ) {
						props.setAttributes( { display: value } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
			];
			if ( attrs.display === 'card' ) {
				controls.push(
					el( components.SelectControl, {
						key: 'state',
						label: __( 'State', domain ),
						value: attrs.state,
						options: window.uscimStates || [],
						onChange: function ( value ) {
							props.setAttributes( { state: value } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} )
				);
			}
			controls.push(
				el( components.ToggleControl, {
					key: 'sources',
					label: __( 'Link to official state sources', domain ),
					checked: !! attrs.sources,
					onChange: function ( value ) {
						props.setAttributes( { sources: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			);
			controls.push(
				el( components.ToggleControl, {
					key: 'since',
					label: __( 'Show the year the limits took effect', domain ),
					checked: !! attrs.since,
					onChange: function ( value ) {
						props.setAttributes( { since: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			);
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el( components.PanelBody, { title: __( 'Display', domain ), initialOpen: true }, controls )
				),
				el( ServerSideRender, { block: 'uscim/minimums', attributes: attrs } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.serverSideRender, window.wp.i18n );
