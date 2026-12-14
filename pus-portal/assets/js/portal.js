/**
 * Pingst Ung portal: small progressive enhancements.
 */
( function () {
	'use strict';

	// Confirm dialogs for forms with data-confirm.
	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var text = form && form.getAttribute ? form.getAttribute( 'data-confirm' ) : null;
		if ( text && ! window.confirm( text ) ) {
			event.preventDefault();
		}
	} );

	// Warn before changing bank account.
	var bank = document.getElementById( 'pus-bank' );
	if ( bank && bank.form ) {
		bank.form.addEventListener( 'submit', function ( event ) {
			var original = bank.getAttribute( 'data-original' ) || '';
			if ( bank.value.trim() !== original && original !== '' ) {
				if ( ! window.confirm( 'Du ändrar bankgiro/postgiro. Föreningens admins och styrelsen får ett varningsmejl. Fortsätta?' ) ) {
					event.preventDefault();
				}
			}
		} );
	}

	// Prevent double submits.
	document.addEventListener( 'submit', function ( event ) {
		if ( event.defaultPrevented ) {
			return;
		}
		var button = event.target.querySelector( 'button[type="submit"], button:not([type])' );
		if ( button && event.target.classList.contains( 'pus-form' ) ) {
			setTimeout( function () {
				button.disabled = true;
			}, 0 );
		}
	} );

	// Close the profile menu when clicking outside.
	document.addEventListener( 'click', function ( event ) {
		document.querySelectorAll( '.pus-profile-menu[open]' ).forEach( function ( menu ) {
			if ( ! menu.contains( event.target ) ) {
				menu.removeAttribute( 'open' );
			}
		} );
	} );
}() );
