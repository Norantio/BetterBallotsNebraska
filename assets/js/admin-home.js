/* Better Ballots → Homepage editor: reorder, show/hide labels, logo picker, unsaved warning. */
( function ( $ ) {
	'use strict';
	var $list = $( '#bbn-sections' );
	var dirty = false;

	function syncOrder() {
		var keys = $list.children( '.bbn-section' ).map( function () {
			return $( this ).data( 'key' );
		} ).get();
		$( '#bbn-order' ).val( keys.join( ',' ) );
	}

	$list.sortable( {
		handle: '.bbn-handle',
		items: '> .bbn-section',
		axis: 'y',
		placeholder: 'bbn-section bbn-section--placeholder',
		update: function () {
			syncOrder();
			dirty = true;
		}
	} );

	// Keyboard-friendly arrows.
	$list.on( 'click', '.bbn-up, .bbn-down', function ( e ) {
		e.preventDefault();
		var $sec = $( this ).closest( '.bbn-section' );
		if ( $( this ).hasClass( 'bbn-up' ) ) {
			$sec.prev( '.bbn-section' ).before( $sec );
		} else {
			$sec.next( '.bbn-section' ).after( $sec );
		}
		$( this ).trigger( 'focus' );
		syncOrder();
		dirty = true;
	} );

	// Live "Showing / Hidden" label.
	$list.on( 'change', '.bbn-show input', function () {
		var $sec = $( this ).closest( '.bbn-section' );
		$sec.toggleClass( 'is-hidden', ! this.checked );
		$sec.find( '.bbn-section__state' ).text( this.checked ? bbnHome.showing : bbnHome.hidden );
	} );

	// Logo picker.
	$list.on( 'click', '.bbn-image__pick', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '.bbn-image' );
		var frame = wp.media( {
			title: bbnHome.pickTitle,
			button: { text: bbnHome.pickButton },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var url = ( a.sizes && a.sizes.medium ) ? a.sizes.medium.url : a.url;
			$box.find( 'input' ).val( a.id );
			$box.find( '.bbn-image__preview' ).html( $( '<img alt="">' ).attr( 'src', url ) );
			dirty = true;
		} );
		frame.open();
	} );
	$list.on( 'click', '.bbn-image__clear', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '.bbn-image' );
		$box.find( 'input' ).val( '' );
		$box.find( '.bbn-image__preview' ).html( $( '<img alt="">' ).attr( 'src', bbnHome.pluginLogo ) );
		dirty = true;
	} );

	// Confirm resets.
	$list.on( 'click', '.bbn-reset', function ( e ) {
		if ( ! window.confirm( $( this ).data( 'confirm' ) ) ) {
			e.preventDefault();
		}
	} );

	// Warn before leaving with unsaved changes.
	$( '#bbn-home-form' ).on( 'input change', function () {
		dirty = true;
	} ).on( 'submit', function () {
		dirty = false;
	} );
	$( window ).on( 'beforeunload', function () {
		if ( dirty ) {
			return bbnHome.unsaved;
		}
	} );

	// Open a section linked from elsewhere (e.g. #bbn-sec-news).
	if ( window.location.hash && /^#bbn-sec-/.test( window.location.hash ) ) {
		$( window.location.hash ).attr( 'open', true );
	}
}( jQuery ) );
