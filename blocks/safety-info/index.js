/* global wp */
( function ( blocks, element, i18n, blockEditor, components, ServerSideRender ) {
	'use strict';
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'lakesidedigital-product-safety-info-gpsr/safety-info', {
		edit: function ( props ) {
			var attrs = props.attributes;
			var postId = props.context && props.context.postId ? props.context.postId : 0;
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Settings', 'lakesidedigital-product-safety-info-gpsr' ) },
						el( components.TextControl, {
							label: __( 'Product ID (empty = current product)', 'lakesidedigital-product-safety-info-gpsr' ),
							type: 'number',
							value: attrs.productId || '',
							onChange: function ( value ) {
								props.setAttributes( { productId: parseInt( value, 10 ) || 0 } );
							},
						} ),
						el( components.ToggleControl, {
							label: __( 'Show heading', 'lakesidedigital-product-safety-info-gpsr' ),
							checked: !! attrs.showHeading,
							onChange: function ( value ) {
								props.setAttributes( { showHeading: value } );
							},
						} )
					)
				),
				attrs.productId || postId
					? el( ServerSideRender, {
							block: 'lakesidedigital-product-safety-info-gpsr/safety-info',
							attributes: Object.assign( {}, attrs, { productId: attrs.productId || postId } ),
					  } )
					: el( 'p', { className: 'psig-placeholder' }, __( 'Product safety information of the current product is shown here.', 'lakesidedigital-product-safety-info-gpsr' ) )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( wp.blocks, wp.element, wp.i18n, wp.blockEditor, wp.components, wp.serverSideRender );
