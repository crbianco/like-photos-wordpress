/**
 * Like Photos admin screens. Plain JavaScript, no libraries.
 *
 * This file only works with what is already on the page: it copies file names,
 * links and shortcodes, ticks checkboxes and asks before disconnecting.
 * It never sees the key.
 */
( function () {
	'use strict';

	const i18n = window.lkphAdmin || {};
	const STORAGE_KEY = 'lkphCopyFormat';

	/**
	 * Reads a message to screen reader users.
	 *
	 * @param {string} message Text to announce.
	 */
	function speak( message ) {
		if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
			window.wp.a11y.speak( message );
		}
	}

	/**
	 * Copies text to the clipboard. Falls back to the old method on pages
	 * that are not served over HTTPS, where the Clipboard API is missing.
	 *
	 * @param {string} text Text to copy.
	 * @return {Promise} Resolves when the text was copied.
	 */
	function copyText( text ) {
		if ( window.navigator.clipboard && window.isSecureContext ) {
			return window.navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			const area = document.createElement( 'textarea' );
			let copied = false;

			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.top = '-1000px';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();

			try {
				copied = document.execCommand( 'copy' );
			} catch {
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
	 *
	 * @param {HTMLElement} button  The button that was pressed.
	 * @param {string}      message Text to show for a moment.
	 */
	function flash( button, message ) {
		let original = button.getAttribute( 'data-lkph-label' );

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
		const button = event.target.closest
			? event.target.closest(
					'[data-lkph-copy-text], [data-lkph-copy-target]'
				)
			: null;
		let target = null;

		if ( ! button ) {
			return;
		}

		event.preventDefault();

		let text = button.getAttribute( 'data-lkph-copy-text' );

		if ( null === text ) {
			target = document.getElementById(
				button.getAttribute( 'data-lkph-copy-target' )
			);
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

				// A plain browser dialog is enough for this rare case.
				// eslint-disable-next-line no-alert
				window.alert( i18n.copyFailed || 'Could not copy.' );
			}
		);
	} );

	/**
	 * File names format on the results screen. The choice is remembered in this
	 * browser only (localStorage). Nothing is sent anywhere.
	 */
	function initCopyFormat() {
		const areas = document.querySelectorAll( '.lkph-filenames' );
		const separator = document.getElementById( 'lkph-copy-separator' );
		const noExtension = document.getElementById( 'lkph-copy-noext' );
		const originals = [];
		let saved = {};

		if ( ! areas.length || ! separator || ! noExtension ) {
			return;
		}

		for ( let index = 0; index < areas.length; index++ ) {
			originals.push(
				areas[ index ].value.split( '\n' ).filter( Boolean )
			);
		}

		try {
			saved =
				JSON.parse(
					window.localStorage.getItem( STORAGE_KEY ) || '{}'
				) || {};
		} catch {
			saved = {};
		}

		if (
			'comma' === saved.separator ||
			'space' === saved.separator ||
			'newline' === saved.separator
		) {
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
			const joinWith = glue();

			for ( let index = 0; index < areas.length; index++ ) {
				areas[ index ].value = originals[ index ]
					.map( function ( name ) {
						return noExtension.checked
							? name.replace( /\.[A-Za-z0-9]{1,5}$/, '' )
							: name;
					} )
					.join( joinWith );
			}
		}

		function remember() {
			try {
				window.localStorage.setItem(
					STORAGE_KEY,
					JSON.stringify( {
						separator: separator.value,
						noExtension: noExtension.checked,
					} )
				);
			} catch {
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
		const form = document.getElementById( 'lkph-connect-form' );

		if ( ! form ) {
			return;
		}

		form.addEventListener( 'submit', function () {
			const button = form.querySelector( 'button[type="submit"]' );

			if ( button ) {
				button.disabled = true;
				button.textContent = i18n.verifying || 'Verifying…';
			}
		} );
	}

	document.addEventListener( 'submit', function ( event ) {
		const form = event.target;

		if (
			form &&
			form.hasAttribute &&
			form.hasAttribute( 'data-lkph-confirm' )
		) {
			// The native dialog keeps this free of custom interface code.
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( i18n.confirmDisconnect || 'Disconnect?' ) ) {
				event.preventDefault();
			}
		}
	} );

	/**
	 * Galleries screen: "Tick all", "Untick all" and a reminder to save.
	 */
	function initVisibilityForm() {
		const form = document.getElementById( 'lkph-visibility-form' );

		if ( ! form ) {
			return;
		}

		const reminders = form.querySelectorAll( '.lkph-unsaved' );

		function remind() {
			for ( let index = 0; index < reminders.length; index++ ) {
				reminders[ index ].hidden = false;
			}
		}

		form.addEventListener( 'change', function ( event ) {
			if ( event.target && 'checkbox' === event.target.type ) {
				remind();
			}
		} );

		form.addEventListener( 'click', function ( event ) {
			const button = event.target.closest
				? event.target.closest( '[data-lkph-tick]' )
				: null;

			if ( ! button ) {
				return;
			}

			event.preventDefault();

			const tick = 'all' === button.getAttribute( 'data-lkph-tick' );
			const boxes = form.querySelectorAll( 'input[name="lkph_show[]"]' );

			for ( let index = 0; index < boxes.length; index++ ) {
				boxes[ index ].checked = tick;
			}

			remind();
		} );
	}

	function init() {
		initCopyFormat();
		initConnectForm();
		initVisibilityForm();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
