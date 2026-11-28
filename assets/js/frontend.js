/* Swap the safety information when a variation is selected. */
( function ( $ ) {
	'use strict';
	$( document ).on( 'found_variation', 'form.variations_form', function ( event, variation ) {
		var $box = $( '.psig-safety-info__content' );
		if ( ! $box.length ) {
			return;
		}
		if ( undefined === $box.data( 'psigOriginal' ) ) {
			$box.data( 'psigOriginal', $box.html() );
		}
		if ( variation && 'string' === typeof variation.psig_html && variation.psig_html.length ) {
			$box.html( variation.psig_html );
		}
	} );
	$( document ).on( 'reset_data', 'form.variations_form', function () {
		var $box = $( '.psig-safety-info__content' );
		if ( undefined !== $box.data( 'psigOriginal' ) ) {
			$box.html( $box.data( 'psigOriginal' ) );
		}
	} );
} )( jQuery );
