/* Better Ballots — small admin helpers. No dependencies. */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		// "Mark reviewed today" in the page editor sidebar.
		var btn = e.target.closest( '.bbn-set-today' );
		if ( btn ) {
			var input = document.getElementById( btn.getAttribute( 'data-target' ) );
			if ( input && window.bbnAdmin ) {
				input.value = window.bbnAdmin.today;
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		// Select-all checkbox on the Sign-ups table.
		if ( e.target.classList && e.target.classList.contains( 'bbn-check-all' ) ) {
			var table = e.target.closest( 'table' );
			table.querySelectorAll( 'tbody input[type="checkbox"]' ).forEach( function ( box ) {
				box.checked = e.target.checked;
			} );
		}
	} );
}() );
