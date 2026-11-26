/**
 * Critical CSS generator: loads sample pages of the site in a hidden frame,
 * reads which template each one uses, and keeps the CSS rules that apply to
 * what is visible on the first screen (desktop and phone width). Runs only
 * in the administrator's browser; only the result is sent to the site.
 */
( function () {
	'use strict';

	var cfg = window.seoWpCriticalCss;
	if ( ! cfg ) {
		return;
	}

	var VIEWPORTS = [
		{ width: 1366, height: 900 },
		{ width: 820, height: 1180 },
		{ width: 390, height: 844 },
	];
	var LOAD_TIMEOUT = 30000;
	var SETTLE_DELAY = 800;
	var IMAGE_WAIT = 5000;

	// Pseudo-classes and pseudo-elements that describe a state or a generated
	// part, not an element: removed before looking an element up, kept in
	// the stored rule.
	var STATE_PSEUDO = /::?(?:before|after|first-line|first-letter|marker|placeholder|selection|backdrop|file-selector-button|-webkit-[\w-]+|-moz-[\w-]+|-ms-[\w-]+)|:(?:hover|focus|focus-visible|focus-within|active|visited|link|target|checked|disabled|enabled|invalid|valid|required|optional|placeholder-shown|autofill|-webkit-autofill)(?![\w-])/g;

	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var plain = 0;
		return text.replace( /%(?:(\d+)\$)?[sd]/g, function ( match, index ) {
			var value = index ? args[ parseInt( index, 10 ) - 1 ] : args[ plain++ ];
			return undefined === value ? '' : String( value );
		} );
	}

	function status( text ) {
		var el = document.querySelector( '.seo-wp-critical-status' );
		if ( el ) {
			el.textContent = text;
		}
	}

	function log( text ) {
		var list = document.querySelector( '.seo-wp-critical-log' );
		if ( list ) {
			var item = document.createElement( 'li' );
			item.textContent = text;
			list.appendChild( item );
		}
	}

	function probeUrl( url ) {
		var parsed = new URL( url, window.location.href );
		parsed.searchParams.set( cfg.probeParam, '1' );
		return parsed.toString();
	}

	function wait( ms ) {
		return new Promise( function ( resolve ) {
			window.setTimeout( resolve, ms );
		} );
	}

	/**
	 * Loads a page in a hidden frame of the given size; resolves with the
	 * frame once it has loaded and settled.
	 */
	function loadFrame( url, viewport ) {
		return new Promise( function ( resolve, reject ) {
			var host = document.querySelector( '.seo-wp-critical-frame-host' );
			var frame = document.createElement( 'iframe' );
			var timer = window.setTimeout( function () {
				frame.remove();
				reject( new Error( format( cfg.i18n.timeout, url ) ) );
			}, LOAD_TIMEOUT );

			frame.setAttribute( 'tabindex', '-1' );
			frame.style.cssText = 'position:absolute;left:-20000px;top:0;border:0;visibility:hidden;width:' + viewport.width + 'px;height:' + viewport.height + 'px;';
			frame.addEventListener( 'load', function () {
				window.clearTimeout( timer );
				var doc = frame.contentDocument;
				var fonts = doc && doc.fonts && doc.fonts.ready ? doc.fonts.ready : Promise.resolve();
				fonts.then( function () {
					return imagesLoaded( doc );
				} ).then( function () {
					return wait( SETTLE_DELAY );
				} ).then( function () {
					resolve( frame );
				} );
			} );
			frame.src = probeUrl( url );
			host.appendChild( frame );
		} );
	}

	/**
	 * Waits until the page's images have loaded (or failed), at most
	 * IMAGE_WAIT ms: images without a fixed size move the content below them
	 * once they arrive, which changes what is on the first screen.
	 */
	function imagesLoaded( doc ) {
		if ( ! doc ) {
			return Promise.resolve();
		}
		var pending = Array.prototype.filter.call( doc.images, function ( img ) {
			return ! img.complete && 'lazy' !== img.loading;
		} ).map( function ( img ) {
			return new Promise( function ( resolve ) {
				img.addEventListener( 'load', resolve, { once: true } );
				img.addEventListener( 'error', resolve, { once: true } );
			} );
		} );
		return Promise.race( [ Promise.all( pending ), wait( IMAGE_WAIT ) ] );
	}

	function resizeFrame( frame, viewport ) {
		frame.style.width = viewport.width + 'px';
		frame.style.height = viewport.height + 'px';
		return wait( SETTLE_DELAY );
	}

	function templateKey( frame ) {
		var meta = frame.contentDocument && frame.contentDocument.querySelector( 'meta[name="seo-wp-template-key"]' );
		return meta ? meta.getAttribute( 'content' ) || '' : '';
	}

	/** Splits a selector list at top-level commas (not inside brackets). */
	function splitSelectors( text ) {
		var parts = [];
		var depth = 0;
		var start = 0;
		for ( var i = 0; i < text.length; i++ ) {
			var c = text.charAt( i );
			if ( '(' === c || '[' === c ) {
				depth++;
			} else if ( ')' === c || ']' === c ) {
				depth--;
			} else if ( ',' === c && 0 === depth ) {
				parts.push( text.slice( start, i ).trim() );
				start = i + 1;
			}
		}
		parts.push( text.slice( start ).trim() );
		return parts.filter( Boolean );
	}

	/** Makes relative url() references absolute against the stylesheet. */
	function absolutizeUrls( css, base ) {
		return css.replace( /url\(\s*(['"]?)([^'")]+)\1\s*\)/g, function ( match, quote, ref ) {
			if ( /^(data:|https?:|\/\/|#)/i.test( ref ) ) {
				return match;
			}
			try {
				return 'url("' + new URL( ref, base ).href + '")';
			} catch ( e ) {
				return match;
			}
		} );
	}

	/**
	 * Measures one viewport: returns { id: { order, text } } for every rule
	 * that applies to something on the first screen.
	 */
	function collect( frame, force, kept ) {
		var win = frame.contentWindow;
		var doc = frame.contentDocument;
		var fold = win.innerHeight;
		var topCache = new Map();
		var matchCache = new Map();

		function topOf( el ) {
			if ( topCache.has( el ) ) {
				return topCache.get( el );
			}
			var node = el;
			var rect = node.getBoundingClientRect();
			// A hidden element has no box: judge it by the nearest visible
			// ancestor, so the rule that hides it is kept as well.
			while ( node.parentElement && 0 === rect.width && 0 === rect.height ) {
				node = node.parentElement;
				rect = node.getBoundingClientRect();
			}
			topCache.set( el, rect.top );
			return rect.top;
		}

		function forced( selector ) {
			return force.some( function ( wanted ) {
				return -1 !== selector.indexOf( wanted );
			} );
		}

		function selectorIsCritical( selector ) {
			if ( matchCache.has( selector ) ) {
				return matchCache.get( selector );
			}
			var lookup = selector.replace( STATE_PSEUDO, '' ).trim();
			var result = false;
			if ( '' === lookup || /^(?:\*|html|body|:root)$/i.test( lookup ) || forced( selector ) ) {
				result = true;
			} else {
				try {
					var found = doc.querySelectorAll( lookup );
					for ( var i = 0; i < found.length && i < 200; i++ ) {
						if ( topOf( found[ i ] ) < fold ) {
							result = true;
							break;
						}
					}
				} catch ( e ) {
					result = false;
				}
			}
			matchCache.set( selector, result );
			return result;
		}

		function walk( rules, id, wrap, base ) {
			for ( var i = 0; i < rules.length; i++ ) {
				var rule = rules[ i ];
				var ruleId = id + '.' + i;
				var order = ruleId;

				if ( win.CSSStyleRule && rule instanceof win.CSSStyleRule ) {
					var selectors = splitSelectors( rule.selectorText ).filter( selectorIsCritical );
					if ( selectors.length && rule.style.cssText ) {
						var text = selectors.join( ',' ) + '{' + rule.style.cssText + '}';
						kept.set( ruleId, { order: order, text: wrap( absolutizeUrls( text, base ) ) } );
					}
				} else if ( win.CSSMediaRule && rule instanceof win.CSSMediaRule ) {
					if ( win.matchMedia( rule.media.mediaText ).matches ) {
						walk( rule.cssRules, ruleId, nest( wrap, '@media ' + rule.media.mediaText ), base );
					}
				} else if ( win.CSSSupportsRule && rule instanceof win.CSSSupportsRule ) {
					if ( win.CSS && win.CSS.supports( rule.conditionText ) ) {
						walk( rule.cssRules, ruleId, nest( wrap, '@supports ' + rule.conditionText ), base );
					}
				} else if ( win.CSSLayerBlockRule && rule instanceof win.CSSLayerBlockRule ) {
					walk( rule.cssRules, ruleId, nest( wrap, '@layer ' + rule.name ), base );
				} else if ( win.CSSLayerStatementRule && rule instanceof win.CSSLayerStatementRule ) {
					kept.set( ruleId, { order: order, text: rule.cssText } );
				} else if ( win.CSSImportRule && rule instanceof win.CSSImportRule ) {
					readSheet( rule.styleSheet, ruleId, wrap );
				} else if ( win.CSSFontFaceRule && rule instanceof win.CSSFontFaceRule ) {
					kept.set( ruleId, { order: order, text: wrap( absolutizeUrls( rule.cssText, base ) ), font: rule.style.getPropertyValue( 'font-family' ).replace( /["']/g, '' ).trim() } );
				} else if ( win.CSSKeyframesRule && rule instanceof win.CSSKeyframesRule ) {
					kept.set( ruleId, { order: order, text: wrap( rule.cssText ), keyframes: rule.name } );
				}
			}
		}

		function nest( wrap, prelude ) {
			return function ( text ) {
				return wrap( prelude + '{' + text + '}' );
			};
		}

		function readSheet( sheet, id, wrap ) {
			if ( ! sheet ) {
				return;
			}
			var rules;
			try {
				rules = sheet.cssRules;
			} catch ( e ) {
				return; // Another domain: the browser does not allow reading it.
			}
			walk( rules, id, wrap, sheet.href || doc.baseURI );
		}

		for ( var s = 0; s < doc.styleSheets.length; s++ ) {
			var sheet = doc.styleSheets[ s ];
			var owner = sheet.ownerNode;
			// Inline <style> blocks stay in the page anyway; print sheets
			// don't matter for the first screen.
			if ( ! owner || 'LINK' !== owner.nodeName || /^print$/i.test( sheet.media.mediaText ) ) {
				continue;
			}
			readSheet( sheet, 's' + s, function ( text ) {
				return text;
			} );
		}
	}

	function compareIds( a, b ) {
		var x = a.split( '.' );
		var y = b.split( '.' );
		for ( var i = 0; i < Math.max( x.length, y.length ); i++ ) {
			if ( undefined === x[ i ] ) {
				return -1;
			}
			if ( undefined === y[ i ] ) {
				return 1;
			}
			var nx = parseInt( x[ i ].replace( /^s/, '' ), 10 );
			var ny = parseInt( y[ i ].replace( /^s/, '' ), 10 );
			if ( nx !== ny ) {
				return nx - ny;
			}
		}
		return 0;
	}

	/** Builds the CSS text: rules in source order, fonts and animations only when used. */
	function assemble( kept ) {
		var entries = Array.from( kept.values() ).sort( function ( a, b ) {
			return compareIds( a.order, b.order );
		} );
		var rules = entries.filter( function ( e ) {
			return ! e.font && ! e.keyframes;
		} ).map( function ( e ) {
			return e.text;
		} ).join( '\n' );

		return entries.filter( function ( e ) {
			if ( e.font ) {
				return e.font && -1 !== rules.indexOf( e.font );
			}
			if ( e.keyframes ) {
				return -1 !== rules.indexOf( e.keyframes );
			}
			return true;
		} ).map( function ( e ) {
			return e.text;
		} ).join( '\n' );
	}

	function save( key, url, css ) {
		var body = new URLSearchParams();
		body.append( 'action', 'seo_wp_critical_css_save' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'template', key );
		body.append( 'url', url );
		body.append( 'css', css );

		return fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( data ) {
			if ( ! data || ! data.success ) {
				throw new Error( ( data && data.data && data.data.message ) || 'save' );
			}
		} );
	}

	/** Generates and saves the critical CSS of one page. */
	function generate( url ) {
		var kept = new Map();
		var force = ( cfg.force || [] ).filter( Boolean );

		return loadFrame( url, VIEWPORTS[ 0 ] ).then( function ( frame ) {
			var key = templateKey( frame );
			if ( ! key ) {
				frame.remove();
				throw new Error( cfg.i18n.noKey );
			}

			collect( frame, force, kept );

			// Measured a second time a little later: scripts that build a
			// header or slider after loading change what the first screen
			// shows.
			var chain = wait( 1500 ).then( function () {
				collect( frame, force, kept );
			} );
			VIEWPORTS.slice( 1 ).forEach( function ( viewport ) {
				chain = chain.then( function () {
					return resizeFrame( frame, viewport );
				} ).then( function () {
					collect( frame, force, kept );
				} );
			} );

			return chain.then( function () {
				frame.remove();
				var css = assemble( kept );
				if ( ! css ) {
					throw new Error( format( cfg.i18n.empty, key ) );
				}
				if ( new Blob( [ css ] ).size > cfg.maxBytes ) {
					throw new Error( format( cfg.i18n.tooBig, key ) );
				}
				return save( key, url, css ).then( function () {
					return key;
				} );
			} );
		} );
	}

	/** Loads every sample page once to find out which template it uses. */
	function discover( urls ) {
		var byKey = {};
		var done = 0;
		var chain = Promise.resolve();

		urls.forEach( function ( url ) {
			chain = chain.then( function () {
				status( format( cfg.i18n.probing, urls.length, done ) );
				return loadFrame( url, VIEWPORTS[ 0 ] ).then( function ( frame ) {
					var key = templateKey( frame );
					frame.remove();
					if ( key && ! byKey[ key ] ) {
						byKey[ key ] = url;
					}
				} ).catch( function ( error ) {
					log( format( cfg.i18n.error, error.message ) );
				} ).then( function () {
					done++;
				} );
			} );
		} );

		return chain.then( function () {
			return byKey;
		} );
	}

	function generateMany( byKey ) {
		var keys = Object.keys( byKey );
		var saved = 0;
		var chain = Promise.resolve();

		keys.forEach( function ( key, index ) {
			chain = chain.then( function () {
				status( format( cfg.i18n.generating, key, index + 1, keys.length ) );
				return generate( byKey[ key ] ).then( function () {
					saved++;
				} ).catch( function ( error ) {
					log( format( cfg.i18n.error, error.message ) );
				} );
			} );
		} );

		return chain.then( function () {
			return saved;
		} );
	}

	function finish( saved ) {
		status( format( cfg.i18n.saved, saved ) );
		if ( saved > 0 ) {
			window.setTimeout( function () {
				window.location.reload();
			}, 1200 );
		}
	}

	function busy( on ) {
		document.querySelectorAll( '.seo-wp-critical-generate-all, .seo-wp-critical-regenerate' ).forEach( function ( button ) {
			button.disabled = on;
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var all = event.target.closest( '.seo-wp-critical-generate-all' );
		var one = event.target.closest( '.seo-wp-critical-regenerate' );
		if ( ! all && ! one ) {
			return;
		}
		event.preventDefault();
		busy( true );

		var run = all
			? discover( cfg.samples || [] ).then( generateMany )
			: generate( one.getAttribute( 'data-url' ) ).then( function () {
				return 1;
			} ).catch( function ( error ) {
				log( format( cfg.i18n.error, error.message ) );
				return 0;
			} );

		run.then( finish ).catch( function ( error ) {
			status( format( cfg.i18n.error, error.message ) );
		} ).then( function () {
			busy( false );
		} );
	} );
}() );
