/* global psigAdmin, wp */
( function ( $ ) {
	'use strict';
	var frame;

	function sync( $field ) {
		var ids = [];
		$field.find( '.psig-doc' ).each( function () {
			ids.push( $( this ).data( 'id' ) );
		} );
		$field.find( 'input[type=hidden]' ).val( ids.join( ',' ) );
	}

	$( document ).on( 'click', '.psig-documents-add', function ( e ) {
		e.preventDefault();
		var $field = $( this ).closest( '.psig-documents-field' );
		frame = wp.media( {
			title: psigAdmin.title,
			button: { text: psigAdmin.button },
			multiple: true,
		} );
		frame.on( 'select', function () {
			var $list = $field.find( '.psig-documents-list' );
			frame.state().get( 'selection' ).each( function ( attachment ) {
				var data = attachment.toJSON();
				if ( $list.find( '.psig-doc[data-id="' + data.id + '"]' ).length ) {
					return;
				}
				var $item = $( '<span class="psig-doc" />' ).attr( 'data-id', data.id ).text( data.title + ' ' );
				$item.append( $( '<a href="#" class="psig-doc-remove" />' ).text( psigAdmin.remove ) );
				$list.append( $item );
			} );
			sync( $field );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.psig-doc-remove', function ( e ) {
		e.preventDefault();
		var $field = $( this ).closest( '.psig-documents-field' );
		$( this ).closest( '.psig-doc' ).remove();
		sync( $field );
	} );
} )( jQuery );
