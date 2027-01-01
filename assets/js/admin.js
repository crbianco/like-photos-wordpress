/**
 * Like Photos admin screens. Plain JavaScript, no libraries.
 *
 * This file only works with text that is already on the page: it copies file names,
 * links and shortcodes, and asks before disconnecting. It never sees the key.
 */
( function () {
	'use strict';

	var i18n = window.lkphAdmin || {};
	var STORAGE_KEY = 'lkphCopyFormat';

	function speak( message ) {
		if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
			window.wp.a11y.speak( message );
		}
	}

	/**
	 * Copies text to the clipboard. Falls back to the old method on pages
	 * that are not served over HTTPS, where the Clipboard API is missing.
	 */
	function copyText( text ) {
		if ( window.navigator.clipboard && window.isSecureContext ) {
			return window.navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			var area = document.createElement( 'textarea' );
			var copied = false;

			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.top = '-1000px';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();

			try {
				copied = document.execCommand( 'copy' );
			} catch ( error ) {
				copied = false;
			}

			document.body.removeChild( area );

			if ( copied ) {
				resolve();
			} else {
				reject();
			}
		} );
	}

	/**
	 * Shows "Copied" on the button for two seconds.
	 */
	function flash( button, message ) {
		var original = button.getAttribute( 'data-lkph-label' );

		if ( null === original ) {
			original = button.textContent;
			button.setAttribute( 'data-lkph-label', original );
		}

		button.textContent = message;
		window.clearTimeout( button.lkphTimer );
		button.lkphTimer = window.setTimeout( function () {
			button.textContent = original;
		}, 2000 );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-lkph-copy-text], [data-lkph-copy-target]' ) : null;
		var target = null;
		var text;

		if ( ! button ) {
			return;
		}

		event.preventDefault();

		text = button.getAttribute( 'data-lkph-copy-text' );

		if ( null === text ) {
			target = document.getElementById( button.getAttribute( 'data-lkph-copy-target' ) );
			text = target ? target.value : '';
		}

		copyText( text ).then(
			function () {
				flash( button, i18n.copied || 'Copied' );
				speak( i18n.copied || 'Copied' );
			},
			function () {
				if ( target ) {
					target.focus();
					target.select();
				}

				window.alert( i18n.copyFailed || 'Could not copy.' );
			}
		);
	} );

	/**
	 * File names format on the results screen. The choice is remembered in this
	 * browser only (localStorage). Nothing is sent anywhere.
	 */
	function initCopyFormat() {
		var areas = document.querySelectorAll( '.lkph-filenames' );
		var separator = document.getElementById( 'lkph-copy-separator' );
		var noExtension = document.getElementById( 'lkph-copy-noext' );
		var originals = [];
		var saved = {};
		var index;

		if ( ! areas.length || ! separator || ! noExtension ) {
			return;
		}

		for ( index = 0; index < areas.length; index++ ) {
			originals.push( areas[ index ].value.split( '\n' ).filter( Boolean ) );
		}

		try {
			saved = JSON.parse( window.localStorage.getItem( STORAGE_KEY ) || '{}' ) || {};
		} catch ( error ) {
			saved = {};
		}

		if ( 'comma' === saved.separator || 'space' === saved.separator || 'newline' === saved.separator ) {
			separator.value = saved.separator;
		}

		noExtension.checked = true === saved.noExtension;

		function glue() {
			if ( 'space' === separator.value ) {
				return ' ';
			}

			if ( 'newline' === separator.value ) {
				return '\n';
			}

			return ', ';
		}

		function apply() {
			var joinWith = glue();
			var position;

			for ( position = 0; position < areas.length; position++ ) {
				areas[ position ].value = originals[ position ]
					.map( function ( name ) {
						return noExtension.checked ? name.replace( /\.[A-Za-z0-9]{1,5}$/, '' ) : name;
					} )
					.join( joinWith );
			}
		}

		function remember() {
			try {
				window.localStorage.setItem(
					STORAGE_KEY,
					JSON.stringify( { separator: separator.value, noExtension: noExtension.checked } )
				);
			} catch ( error ) {
				// Private mode or storage is full. The format still applies on this page.
			}

			apply();
		}

		separator.addEventListener( 'change', remember );
		noExtension.addEventListener( 'change', remember );
		apply();
	}

	/**
	 * "Verify" shows that something is happening, and cannot be pressed twice.
	 */
	function initConnectForm() {
		var form = document.getElementById( 'lkph-connect-form' );

		if ( ! form ) {
			return;
		}

		form.addEventListener( 'submit', function () {
			var button = form.querySelector( 'button[type="submit"]' );

			if ( button ) {
				button.disabled = true;
				button.textContent = i18n.verifying || 'Verifying…';
			}
		} );
	}

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;

		if ( form && form.hasAttribute && form.hasAttribute( 'data-lkph-confirm' ) ) {
			if ( ! window.confirm( i18n.confirmDisconnect || 'Disconnect?' ) ) {
				event.preventDefault();
			}
		}
	} );

	function init() {
		initCopyFormat();
		initConnectForm();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
