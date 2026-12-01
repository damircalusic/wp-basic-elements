import domReady from '@wordpress/dom-ready';

const storageKey = 'wpbe_active_tab';

/**
 * Read the saved tab. Browser storage can be blocked (privacy modes, disabled site data),
 * so every access is wrapped and the page still works without it.
 *
 * @return {string|null} Saved tab id.
 */
const getSavedTab = () => {
	try {
		return window.localStorage.getItem( storageKey );
	} catch {
		return null;
	}
};

/**
 * Save the active tab.
 *
 * @param {string} tabId Tab id.
 */
const saveTab = ( tabId ) => {
	try {
		window.localStorage.setItem( storageKey, tabId );
	} catch {
		// Storage unavailable: the active tab is simply not remembered.
	}
};

domReady( function () {
	// Tab navigation
	const tabs = Array.from( document.querySelectorAll( '.wpbe-nav-item' ) );
	const panels = document.querySelectorAll( '.wpbe-panel' );

	if ( tabs.length ) {
		const activate = ( tab, focus = false ) => {
			const tabId = tab.dataset.tab;

			tabs.forEach( ( item ) => {
				const isActive = item === tab;
				item.classList.toggle( 'is-active', isActive );
				item.setAttribute(
					'aria-selected',
					isActive ? 'true' : 'false'
				);
				item.setAttribute( 'tabindex', isActive ? '0' : '-1' );
			} );

			panels.forEach( ( panel ) => {
				panel.classList.toggle(
					'is-active',
					panel.dataset.panel === tabId
				);
			} );

			if ( focus ) {
				tab.focus();
			}

			saveTab( tabId );
		};

		tabs.forEach( ( tab, index ) => {
			tab.addEventListener( 'click', () => activate( tab ) );

			// Keyboard support for the vertical tablist.
			tab.addEventListener( 'keydown', ( event ) => {
				// Leave browser and OS shortcuts (e.g. Alt+Left = Back) alone.
				if ( event.altKey || event.ctrlKey || event.metaKey ) {
					return;
				}

				// In right-to-left languages the tabs run right to left on small
				// screens, so Left means "next".
				const isRtl =
					window.getComputedStyle( tab ).direction === 'rtl';
				const forwardKey = isRtl ? 'ArrowLeft' : 'ArrowRight';
				const backwardKey = isRtl ? 'ArrowRight' : 'ArrowLeft';
				let next = null;

				switch ( event.key ) {
					case 'ArrowDown':
					case forwardKey:
						next = tabs[ ( index + 1 ) % tabs.length ];
						break;
					case 'ArrowUp':
					case backwardKey:
						next =
							tabs[ ( index - 1 + tabs.length ) % tabs.length ];
						break;
					case 'Home':
						next = tabs[ 0 ];
						break;
					case 'End':
						next = tabs[ tabs.length - 1 ];
						break;
				}

				if ( next ) {
					event.preventDefault();
					activate( next, true );
				}
			} );
		} );

		// Restore saved tab (compared as data, never used in a selector).
		const savedTab = getSavedTab();
		const savedTabButton = tabs.find(
			( tab ) => tab.dataset.tab === savedTab
		);

		if ( savedTabButton ) {
			activate( savedTabButton );
		}
	}

	// Toggle all checkboxes in a section
	document.querySelectorAll( '.wpbe-toggle-all' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const card = button.closest( '.wpbe-card' );
			if ( ! card ) {
				return;
			}

			// Disruptive options (e.g. disabling Application Passwords) are skipped.
			const checkboxes = card.querySelectorAll(
				'input[type="checkbox"]:not([data-wpbe-no-toggle-all])'
			);
			if ( ! checkboxes.length ) {
				return;
			}

			const anyUnchecked = Array.from( checkboxes ).some(
				( cb ) => ! cb.checked
			);
			checkboxes.forEach( ( cb ) => {
				cb.checked = anyUnchecked;
			} );
		} );
	} );
} );
