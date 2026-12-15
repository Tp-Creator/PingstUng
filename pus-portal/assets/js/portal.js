/**
 * Pingst Ung portal: progressive enhancements. Everything works without JavaScript.
 */
( function () {
	'use strict';

	var $$ = function ( selector, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( selector ) );
	};

	/* Confirm dialogs for forms with data-confirm. */
	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var text = form && form.getAttribute ? form.getAttribute( 'data-confirm' ) : null;
		if ( text && ! window.confirm( text ) ) {
			event.preventDefault();
		}
	} );

	/* Warn before changing bank account. */
	var bank = document.getElementById( 'pus-bank' );
	if ( bank && bank.form ) {
		bank.form.addEventListener( 'submit', function ( event ) {
			var original = bank.getAttribute( 'data-original' ) || '';
			if ( original !== '' && bank.value.trim() !== original ) {
				if ( ! window.confirm( 'Du ändrar bankgiro/postgiro. Föreningens admins och styrelsen får ett varningsmejl. Fortsätta?' ) ) {
					event.preventDefault();
				}
			}
		} );
	}

	/* Inline validation for forms marked data-pus-validate. */
	function fieldError( input, message ) {
		var holder = input.closest( '.pus-field, .pus-check' );
		if ( ! holder ) {
			return;
		}
		var existing = holder.querySelector( '.pus-error' );
		if ( existing ) {
			existing.remove();
		}
		input.classList.toggle( 'is-invalid', !! message );
		holder.classList.toggle( 'is-invalid', !! message );
		input.setAttribute( 'aria-invalid', message ? 'true' : 'false' );
		if ( message ) {
			var el = document.createElement( 'span' );
			el.className = 'pus-error';
			el.id = ( input.id || 'pus' ) + '-error';
			el.textContent = message;
			holder.appendChild( el );
			input.setAttribute( 'aria-errormessage', el.id );
		}
	}

	function validate( input ) {
		if ( ! input.required ) {
			return true;
		}
		var empty = input.type === 'checkbox' ? ! input.checked : input.value.trim() === '';
		var message = '';
		if ( empty ) {
			message = input.type === 'checkbox' ? 'Du behöver kryssa i rutan för att skicka.' : 'Fyll i det här fältet.';
		} else if ( input.inputMode === 'numeric' && ! /\d/.test( input.value ) ) {
			message = 'Ange ett belopp i kronor.';
		}
		fieldError( input, message );
		return ! message;
	}

	$$( 'form[data-pus-validate]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			var first = null;
			$$( '[required]', form ).forEach( function ( input ) {
				if ( ! validate( input ) && ! first ) {
					first = input;
				}
			} );
			if ( first ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				first.focus();
				first.scrollIntoView( { block: 'center', behavior: 'smooth' } );
			}
		} );
		$$( '[required]', form ).forEach( function ( input ) {
			input.addEventListener( input.type === 'checkbox' ? 'change' : 'blur', function () {
				if ( input.classList.contains( 'is-invalid' ) || input.type === 'checkbox' ) {
					validate( input );
				}
			} );
		} );
	} );

	/* Prevent double submits. */
	document.addEventListener( 'submit', function ( event ) {
		if ( event.defaultPrevented ) {
			return;
		}
		var button = event.target.querySelector( 'button[type="submit"]' );
		if ( button && event.target.classList.contains( 'pus-form' ) ) {
			setTimeout( function () {
				button.disabled = true;
			}, 0 );
		}
	} );

	/* Close open menus when clicking elsewhere or pressing Escape. */
	document.addEventListener( 'click', function ( event ) {
		$$( 'details.pus-menu[open]' ).forEach( function ( menu ) {
			if ( ! menu.contains( event.target ) ) {
				menu.removeAttribute( 'open' );
			}
		} );
	} );
	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' ) {
			$$( 'details.pus-menu[open]' ).forEach( function ( menu ) {
				menu.removeAttribute( 'open' );
				menu.querySelector( 'summary' ).focus();
			} );
		}
	} );

	/* List filter tabs, search and select filters (e.g. association and type on the board). */
	var tabs = $$( '[data-pus-filter]' );
	var search = document.querySelector( '[data-pus-search]' );
	var selects = $$( 'select[data-pus-attr]' );
	var items = $$( '.pus-list__item' );
	var none = document.querySelector( '.pus-list__none' );
	var activeTab = tabs.filter( function ( tab ) {
		return tab.classList.contains( 'is-active' );
	} )[ 0 ];
	var active = activeTab ? activeTab.getAttribute( 'data-pus-filter' ) : 'all';

	function applyFilter() {
		var query = search ? search.value.trim().toLowerCase() : '';
		var shown = 0;
		items.forEach( function ( item ) {
			var okGroup = active === 'all' || item.getAttribute( 'data-group' ) === active;
			var okSearch = ! query || ( item.getAttribute( 'data-search' ) || '' ).indexOf( query ) !== -1;
			var okSelects = selects.every( function ( select ) {
				return ! select.value || item.getAttribute( 'data-' + select.getAttribute( 'data-pus-attr' ) ) === select.value;
			} );
			item.hidden = ! ( okGroup && okSearch && okSelects );
			if ( ! item.hidden ) {
				shown++;
			}
		} );
		if ( none ) {
			none.hidden = shown > 0;
		}
	}

	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			active = tab.getAttribute( 'data-pus-filter' );
			tabs.forEach( function ( other ) {
				var on = other === tab;
				other.classList.toggle( 'is-active', on );
				other.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			applyFilter();
			// Keep the tab in the address so "back" returns to it.
			if ( window.history.replaceState && /[?&]vy=ansokningar/.test( window.location.search ) ) {
				var url = new URL( window.location.href );
				url.searchParams.set( 'flik', active );
				window.history.replaceState( null, '', url );
			}
		} );
	} );
	if ( search ) {
		search.addEventListener( 'input', applyFilter );
	}
	selects.forEach( function ( select ) {
		select.addEventListener( 'change', applyFilter );
	} );
	if ( items.length && ( tabs.length || selects.length ) ) {
		applyFilter();
	}

	/* Board decision: a message is required for supplement and rejection. */
	$$( 'form[data-pus-decide]' ).forEach( function ( form ) {
		var message = form.querySelector( 'textarea[name="message"]' );
		var placeholders = {
			approved: 'Valfri hälsning, till exempel villkor för bidraget',
			supplement: 'Skriv vad som saknas, till exempel en budget per deltagare',
			rejected: 'Skriv en kort motivering till beslutet',
			paid: 'Valfritt, till exempel datum för utbetalningen',
			review: 'Valfritt meddelande'
		};
		form.addEventListener( 'change', function ( event ) {
			if ( event.target.name !== 'status' || ! message ) {
				return;
			}
			var value = event.target.value;
			message.required = value === 'supplement' || value === 'rejected';
			message.placeholder = placeholders[ value ] || '';
		} );
	} );

	/* Drop zones: list selected files and highlight on drag. */
	function formatSize( bytes ) {
		if ( bytes < 1024 * 1024 ) {
			return Math.max( 1, Math.round( bytes / 1024 ) ) + ' kB';
		}
		return ( bytes / 1024 / 1024 ).toFixed( 1 ).replace( '.', ',' ) + ' MB';
	}

	$$( '[data-pus-drop]' ).forEach( function ( drop ) {
		var input = drop.querySelector( 'input[type="file"]' );
		var list = drop.querySelector( '.pus-drop__list' );
		var icon = '<svg class="pus-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>';
		input.addEventListener( 'change', function () {
			list.innerHTML = '';
			Array.prototype.forEach.call( input.files, function ( file ) {
				var li = document.createElement( 'li' );
				var name = document.createElement( 'span' );
				var size = document.createElement( 'span' );
				name.textContent = file.name;
				size.textContent = formatSize( file.size );
				li.innerHTML = icon;
				li.appendChild( name );
				li.appendChild( size );
				list.appendChild( li );
			} );
		} );
		[ 'dragenter', 'dragover' ].forEach( function ( type ) {
			input.addEventListener( type, function () {
				drop.classList.add( 'is-over' );
			} );
		} );
		[ 'dragleave', 'drop' ].forEach( function ( type ) {
			input.addEventListener( type, function () {
				drop.classList.remove( 'is-over' );
			} );
		} );
	} );
}() );
