/* Better Ballots Nebraska — front end: display switch and phone menu. No dependencies. */
( function () {
	'use strict';
	var root = document.documentElement;
	var KEY = 'bbn-theme';

	function current() {
		return root.getAttribute( 'data-bbn-theme' ) || 'light';
	}

	function apply( theme ) {
		if ( theme === 'light' ) {
			root.removeAttribute( 'data-bbn-theme' );
		} else {
			root.setAttribute( 'data-bbn-theme', theme );
		}
		try {
			localStorage.setItem( KEY, theme );
		} catch ( e ) {}
		sync();
	}

	function sync() {
		var buttons = document.querySelectorAll( '[data-bbn-set]' );
		for ( var i = 0; i < buttons.length; i++ ) {
			buttons[ i ].setAttribute( 'aria-pressed', buttons[ i ].getAttribute( 'data-bbn-set' ) === current() ? 'true' : 'false' );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var set = e.target.closest( '[data-bbn-set]' );
		if ( set ) {
			apply( set.getAttribute( 'data-bbn-set' ) );
			return;
		}
		var toggle = e.target.closest( '.bbn-menu-toggle' );
		if ( toggle ) {
			var nav = document.getElementById( toggle.getAttribute( 'aria-controls' ) );
			var open = toggle.getAttribute( 'aria-expanded' ) !== 'true';
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( nav ) {
				nav.classList.toggle( 'is-open', open );
			}
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) {
			return;
		}
		var toggle = document.querySelector( '.bbn-menu-toggle[aria-expanded="true"]' );
		if ( toggle ) {
			toggle.click();
			toggle.focus();
		}
	} );

	sync();
}() );
