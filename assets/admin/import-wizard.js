/**
 * Drives the Import Wizard's admin-ajax batch loop (posts, then terms,
 * then Yoast author settings). Vanilla JS, no dependencies; loaded only
 * on the SEO-WP > Import screen.
 */
( function () {
	'use strict';

	function post( body, action ) {
		var params = new URLSearchParams();

		Object.keys( body ).forEach( function ( key ) {
			params.append( key, body[ key ] );
		} );
		params.append( 'action', action || window.seoWpImport.action );
		params.append( 'nonce', window.seoWpImport.nonce );

		return fetch( window.seoWpImport.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: params.toString(),
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	// Saves whether the other plugin is replaced or keeps running alongside.
	function applyChoice( sourceEl ) {
		var i18n = window.seoWpImport.i18n;
		var panel = sourceEl.querySelector( '.seo-wp-import-after' );
		var status = panel.querySelector( '.seo-wp-import-apply-status' );
		var button = panel.querySelector( '.seo-wp-import-apply' );
		var choice = panel.querySelector( 'input[type="radio"]:checked' );

		if ( ! choice ) {
			status.textContent = i18n.chooseFirst;
			return;
		}

		if ( 'replace' === choice.value ) {
			var question = '1' === panel.getAttribute( 'data-seo-wp-redirects' ) ? i18n.confirmRedirects : i18n.confirmReplace;
			if ( ! window.confirm( question ) ) { // eslint-disable-line no-alert
				return;
			}
		}

		button.disabled = true;
		status.textContent = i18n.applying;

		post( { source: sourceEl.getAttribute( 'data-seo-wp-source' ), mode: choice.value }, window.seoWpImport.afterAction )
			.then( function ( response ) {
				status.textContent = ( response && response.data && response.data.message ) || i18n.error;
				button.disabled = false;
			} )
			.catch( function () {
				status.textContent = i18n.error;
				button.disabled = false;
			} );
	}

	function describeEntry( entry ) {
		if ( 'redirects-skipped' === entry.type ) {
			return entry.note;
		}

		var fields = ( entry.fields || [] ).join( ', ' );
		var skipped = ( entry.skipped || [] ).join( ', ' );
		var suffix = entry.dry_run ? ' (preview)' : '';

		var detail = fields ? ': ' + fields : '';
		if ( skipped ) {
			// Present in the source plugin but SEO-WP already had a value
			// there (from a previous import or a manual edit) — never
			// overwritten, so this is expected, not a failure.
			detail += ( fields ? '; ' : ': ' ) + 'already set, left alone: ' + skipped;
		}
		if ( ! detail ) {
			detail = ' — no changes';
		}

		// The "settings" entry (Batch::run_settings()) is a single global
		// import step, not tied to one object, so it carries no id.
		if ( 'settings' === entry.type ) {
			return 'settings' + suffix + detail;
		}

		return entry.type + ' #' + entry.id + suffix + detail;
	}

	function appendLog( container, entries ) {
		( entries || [] ).forEach( function ( entry ) {
			var line = document.createElement( 'div' );
			line.className = 'seo-wp-import-log-entry';
			line.textContent = describeEntry( entry );
			container.appendChild( line );
		} );
		container.scrollTop = container.scrollHeight;
	}

	function run( sourceEl, dryRun ) {
		var source = sourceEl.getAttribute( 'data-seo-wp-source' );
		var progressWrap = sourceEl.querySelector( '.seo-wp-import-progress' );
		var status = progressWrap.querySelector( '.seo-wp-import-status' );
		var logEl = sourceEl.querySelector( '.seo-wp-import-log' );
		var buttons = sourceEl.querySelectorAll( '.seo-wp-import-run' );

		buttons.forEach( function ( button ) {
			button.disabled = true;
		} );
		progressWrap.hidden = false;
		logEl.textContent = '';
		status.textContent = window.seoWpImport.i18n.processing;

		function step( stage, page ) {
			post( { source: source, stage: stage, page: page, dry_run: dryRun ? 1 : 0 } )
				.then( function ( response ) {
					if ( ! response || ! response.success ) {
						status.textContent = window.seoWpImport.i18n.error;
						buttons.forEach( function ( button ) {
							button.disabled = false;
						} );
						return;
					}

					var data = response.data;
					appendLog( logEl, data.entries );

					if ( data.done ) {
						status.textContent = window.seoWpImport.i18n.done;
						buttons.forEach( function ( button ) {
							button.disabled = false;
						} );

						if ( ! dryRun ) {
							var after = sourceEl.querySelector( '.seo-wp-import-after' );
							if ( after ) {
								after.hidden = false;
							}
						}

						return;
					}

					status.textContent = data.stage + ' – ' + data.page;
					step( data.stage, data.page );
				} )
				.catch( function () {
					status.textContent = window.seoWpImport.i18n.error;
					buttons.forEach( function ( button ) {
						button.disabled = false;
					} );
				} );
		}

		step( 'posts', 1 );
	}

	document.addEventListener( 'click', function ( event ) {
		var runButton = event.target.closest( '.seo-wp-import-run' );
		if ( runButton ) {
			event.preventDefault();
			var runSourceEl = runButton.closest( '[data-seo-wp-source]' );
			if ( runSourceEl ) {
				run( runSourceEl, '1' === runButton.getAttribute( 'data-seo-wp-dry-run' ) );
			}
			return;
		}

		var applyButton = event.target.closest( '.seo-wp-import-apply' );
		if ( applyButton ) {
			event.preventDefault();
			var applySourceEl = applyButton.closest( '[data-seo-wp-source]' );
			if ( applySourceEl ) {
				applyChoice( applySourceEl );
			}
		}
	} );
} )();
