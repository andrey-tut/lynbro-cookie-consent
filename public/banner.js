/**
 * Cookie consent banner — front-end logic (vanilla JS, no dependencies).
 *
 * Responsibilities:
 *  - Show/hide the banner based on stored consent and consent version.
 *  - Store the visitor choice in a cookie (JSON: categories + version + timestamp).
 *  - Update Google Consent Mode v2 signals after a choice.
 *  - Honor Global Privacy Control (GPC) for opt-out modes with a visible toast.
 *  - Activate scripts marked <script type="text/plain" data-lynbro-cc="cat">.
 *  - Restore consent-gated embeds (YouTube/Maps/Vimeo/…) on consent or click.
 *  - Bridge consent state into the WP Consent API when present.
 *  - Record the decision in the local consent log (REST, nonce-protected).
 *  - Expose a small API and dispatch a "lynbro_cc:consent" event.
 *
 * @package LynbroCookieConsent
 */
( function () {
	'use strict';

	var cfg = window.lynbroCookieConsentConfig || {};
	var COOKIE = cfg.cookieName || 'lynbro_cc_consent';
	var VERSION = parseInt( cfg.consentVersion, 10 ) || 1;
	var MODE = cfg.mode || 'opt-in';

	// Geo mode: the server picked the model from the visitor's country, but a page
	// cache can hand a page made for a US visitor (opt-out) to someone in Europe.
	// A European time zone always gets opt-in, whatever the page says.
	function inEuropeanTimeZone() {
		try {
			var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
			return 0 === tz.indexOf( 'Europe/' ) ||
				/^(Atlantic\/(Reykjavik|Canary|Madeira|Azores|Faroe)|Arctic\/Longyearbyen|Asia\/(Nicosia|Famagusta)|America\/(Cayenne|Guadeloupe|Martinique)|Indian\/(Reunion|Mayotte))$/.test( tz );
		} catch ( e ) {
			return false;
		}
	}
	if ( cfg.geo && 'opt-in' !== MODE && inEuropeanTimeZone() ) {
		MODE = 'opt-in';
	}
	var DAYS = parseInt( cfg.cookieDays, 10 ) || 365;
	var CAT_SIGNALS = cfg.categorySignals || {};
	var ALLOW_KEY = 'lynbro_cc_embed_allow'; // localStorage key: per-service "always allow".

	/* ---------- Language (cache-safe, client-side only) ---------- */

	var TRANSLATIONS = cfg.translations || {}; // { locale: { key: text } }.
	var LOCALES = cfg.locales || {};           // { locale: label } for the switcher.
	var LANG_COOKIE = cfg.langCookie || 'lynbro_cc_lang';
	var currentLocale = cfg.lang || 'en_US';

	// Normalise a BCP-47 / WP locale to a comparable lowercase form.
	function normLocale( code ) {
		return ( '' + code ).toLowerCase().replace( /-/g, '_' );
	}

	// Offered locales as a lookup of normalised => original key.
	function offeredLookup() {
		var map = {};
		for ( var loc in TRANSLATIONS ) {
			if ( TRANSLATIONS.hasOwnProperty( loc ) ) {
				map[ normLocale( loc ) ] = loc;
			}
		}
		return map;
	}

	// An offered locale for one code: exact (da_DK) or by language (da -> da_DK).
	function matchOffered( code ) {
		if ( ! code ) {
			return null;
		}
		var offered = offeredLookup();
		var want = normLocale( code );
		if ( offered[ want ] ) {
			return offered[ want ];
		}
		var base = want.split( '_' )[ 0 ];
		for ( var key in offered ) {
			if ( offered.hasOwnProperty( key ) && key.split( '_' )[ 0 ] === base ) {
				return offered[ key ];
			}
		}
		return null;
	}

	// Choose the best offered locale for the visitor from navigator.languages.
	function detectLocale() {
		var offered = offeredLookup();
		var langs = ( navigator && navigator.languages && navigator.languages.length )
			? navigator.languages
			: ( navigator && navigator.language ? [ navigator.language ] : [] );

		for ( var i = 0; i < langs.length; i++ ) {
			var want = normLocale( langs[ i ] );
			// Exact match (e.g. de_de) wins.
			if ( offered[ want ] ) {
				return offered[ want ];
			}
			// Language-only match (e.g. "de" -> first offered de_*).
			var base = want.split( '_' )[ 0 ];
			for ( var key in offered ) {
				if ( offered.hasOwnProperty( key ) && key.split( '_' )[ 0 ] === base ) {
					return offered[ key ];
				}
			}
		}
		return null;
	}

	// Apply a locale's strings to every marked banner element.
	function applyLocale( locale ) {
		var strings = TRANSLATIONS[ locale ];
		if ( ! strings ) {
			return;
		}
		currentLocale = locale;

		var textNodes = document.querySelectorAll( '[data-lynbro-cc-text]' );
		Array.prototype.forEach.call( textNodes, function ( node ) {
			var key = node.getAttribute( 'data-lynbro-cc-text' );
			// An empty string would wipe a label the server already rendered.
			if ( strings.hasOwnProperty( key ) && '' !== strings[ key ] ) {
				node.textContent = strings[ key ];
			}
		} );

		// Description allows a small set of inline HTML supplied by the owner.
		var htmlNodes = document.querySelectorAll( '[data-lynbro-cc-html]' );
		Array.prototype.forEach.call( htmlNodes, function ( node ) {
			var key = node.getAttribute( 'data-lynbro-cc-html' );
			if ( strings.hasOwnProperty( key ) && '' !== strings[ key ] ) {
				node.innerHTML = sanitizeInline( strings[ key ] );
			}
		} );

		if ( root ) {
			root.setAttribute( 'lang', locale.split( '_' )[ 0 ] );
		}
		// The new text may be longer or shorter: re-check the phone clamp.
		syncMore();
	}

	// The language the page itself declares in <html lang> (da-DK -> da_DK), as an
	// offered locale, or null. On a multisite with one language per site (/da/,
	// /en/) this is the only reliable page language in the browser.
	function htmlLocale() {
		var el = document.documentElement;
		var code = el ? ( el.getAttribute( 'lang' ) || '' ) : '';
		return code ? matchOffered( code ) : null;
	}

	// The remembered switcher choice is stored as "locale|page-locale": it only
	// applies on pages in the same language it was made on, so a choice made on
	// the English site of a multisite does not follow the visitor to /da/.
	function readSavedLocale( pageLoc ) {
		var raw = readCookie( LANG_COOKIE );
		if ( ! raw ) {
			return null;
		}
		var parts = ( '' + raw ).split( '|' );
		var loc = parts[ 0 ];
		var madeOn = parts.length > 1 ? parts[ 1 ] : '';
		if ( ! TRANSLATIONS[ loc ] ) {
			return null;
		}
		if ( pageLoc && madeOn !== pageLoc ) {
			return null; // Made on a page in another language (or by an older version).
		}
		return loc;
	}

	// Allow only the same limited inline tags the server permits in the description.
	function sanitizeInline( html ) {
		var tmp = document.createElement( 'div' );
		tmp.innerHTML = '' + html;
		var allowed = { A: 1, STRONG: 1, EM: 1, BR: 1 };
		var walker = tmp.querySelectorAll( '*' );
		Array.prototype.forEach.call( walker, function ( el ) {
			if ( ! el.parentNode ) {
				return; // Already detached by a previous replacement.
			}
			if ( ! allowed[ el.tagName ] ) {
				// Replace disallowed element with its text content.
				el.parentNode.replaceChild( document.createTextNode( el.textContent || '' ), el );
				return;
			}
			// Strip event handlers / unsafe attributes.
			Array.prototype.slice.call( el.attributes ).forEach( function ( attr ) {
				var n = attr.name.toLowerCase();
				if ( 'A' === el.tagName && ( 'href' === n || 'title' === n || 'rel' === n || 'target' === n ) ) {
					if ( 'href' === n && /^\s*javascript:/i.test( attr.value ) ) {
						el.removeAttribute( attr.name );
					}
					return;
				}
				el.removeAttribute( attr.name );
			} );
		} );
		return tmp.innerHTML;
	}

	// Build the in-banner language switcher dropdown.
	function setupSwitcher() {
		if ( ! cfg.langSwitcher || ! root ) {
			return;
		}
		var wrap = root.querySelector( '.lynbro-cc__lang' );
		var select = root.querySelector( '[data-lynbro-cc-lang-select]' );
		if ( ! wrap || ! select ) {
			return;
		}
		var count = 0;
		for ( var loc in LOCALES ) {
			if ( ! LOCALES.hasOwnProperty( loc ) || ! TRANSLATIONS[ loc ] ) {
				continue;
			}
			var opt = document.createElement( 'option' );
			opt.value = loc;
			opt.textContent = LOCALES[ loc ];
			select.appendChild( opt );
			count++;
		}
		if ( count < 2 ) {
			return; // Nothing to switch between.
		}
		select.value = currentLocale;
		wrap.hidden = false;
		select.addEventListener( 'change', function () {
			applyLocale( select.value );
			writeCookie( LANG_COOKIE, select.value + '|' + ( htmlLocale() || '' ), DAYS );
			sendStat( 'lang_switch', shownAt ? ( Date.now() - shownAt ) : 0 );
		} );
	}

	// Decide the banner language. The page language wins, the browser is only a
	// fallback (ops 2026-11-18: an English browser on a Danish page saw English):
	//  1. multilingual plugin language (it is in the URL);
	//  2. a switcher choice made on a page in this same language;
	//  3. the page's <html lang>;
	//  4. the server's page/site locale;
	//  5. the browser language (only when the page language has no translation).
	// The server renders the English source (plugin-bundled .mo files are not
	// loaded server-side), so applying the locale here is what makes the banner
	// Danish on a Danish site.
	function initLanguage() {
		var target = null;
		var pageLoc = htmlLocale();
		var urlLoc = cfg.langFromUrl ? matchOffered( cfg.lang ) : null;
		var saved = readSavedLocale( urlLoc || pageLoc );
		if ( urlLoc ) {
			target = urlLoc;
		} else if ( saved ) {
			target = saved;
		} else if ( pageLoc ) {
			target = pageLoc;
		} else if ( cfg.lang && matchOffered( cfg.lang ) ) {
			target = matchOffered( cfg.lang );
		} else if ( cfg.autoDetectLang ) {
			target = detectLocale();
		}
		if ( target && TRANSLATIONS[ target ] ) {
			applyLocale( target );
		}
		setupSwitcher();
	}

	/* ---------- Cookie helpers ---------- */

	function readCookie( name ) {
		var match = document.cookie.match(
			new RegExp( '(?:^|; )' + name.replace( /([.*+?^${}()|[\]\\])/g, '\\$1' ) + '=([^;]*)' )
		);
		return match ? decodeURIComponent( match[ 1 ] ) : null;
	}

	function writeCookie( name, value, days ) {
		var date = new Date();
		date.setTime( date.getTime() + days * 24 * 60 * 60 * 1000 );
		var secure = ( 'https:' === location.protocol ) ? '; Secure' : '';
		document.cookie =
			name + '=' + encodeURIComponent( value ) +
			'; expires=' + date.toUTCString() +
			'; path=' + ( cfg.cookiePath || '/' ) + '; SameSite=Lax' + secure;
	}

	function getStoredConsent() {
		var raw = readCookie( COOKIE );
		if ( ! raw ) {
			return null;
		}
		try {
			var data = JSON.parse( raw );
			if ( ! data || data.v !== VERSION ) {
				return null; // Outdated consent version -> ask again.
			}
			return data;
		} catch ( e ) {
			return null;
		}
	}

	/* ---------- Consent model ---------- */

	// Optional categories the owner enabled (everything except locked "necessary").
	function optionalCategories() {
		var keys = [];
		for ( var k in CAT_SIGNALS ) {
			if ( CAT_SIGNALS.hasOwnProperty( k ) && 'necessary' !== k ) {
				keys.push( k );
			}
		}
		return keys;
	}

	function allGranted() {
		var out = { necessary: true };
		optionalCategories().forEach( function ( k ) {
			out[ k ] = true;
		} );
		return out;
	}

	function allDenied() {
		var out = { necessary: true };
		optionalCategories().forEach( function ( k ) {
			out[ k ] = false;
		} );
		return out;
	}

	/* ---------- Global Privacy Control (GPC) ---------- */

	function gpcSignalPresent() {
		try {
			return navigator && true === navigator.globalPrivacyControl;
		} catch ( e ) {
			return false;
		}
	}

	/* ---------- Google Consent Mode v2 ---------- */

	function gtagAvailable() {
		return cfg.enableGcm && typeof window.gtag === 'function';
	}

	function updateGcm( categories ) {
		if ( ! gtagAvailable() ) {
			return;
		}
		var update = {};
		for ( var cat in CAT_SIGNALS ) {
			if ( ! CAT_SIGNALS.hasOwnProperty( cat ) ) {
				continue;
			}
			var granted = !! categories[ cat ];
			CAT_SIGNALS[ cat ].forEach( function ( signal ) {
				update[ signal ] = granted ? 'granted' : 'denied';
			} );
		}
		window.gtag( 'consent', 'update', update );
	}

	/* ---------- Microsoft (UET Consent Mode, Clarity) and Matomo ---------- */

	function signalGranted( categories, signal ) {
		for ( var cat in CAT_SIGNALS ) {
			if ( CAT_SIGNALS.hasOwnProperty( cat ) && CAT_SIGNALS[ cat ].indexOf( signal ) !== -1 && categories[ cat ] ) {
				return true;
			}
		}
		return false;
	}

	function updateVendorSignals( categories ) {
		var ad = signalGranted( categories, 'ad_storage' ) ? 'granted' : 'denied';
		var analytics = signalGranted( categories, 'analytics_storage' ) ? 'granted' : 'denied';
		if ( cfg.msConsent ) {
			try {
				window.uetq = window.uetq || [];
				window.uetq.push( 'consent', 'update', { ad_storage: ad } );
				if ( typeof window.clarity === 'function' ) {
					window.clarity( 'consentv2', { ad_Storage: ad, analytics_Storage: analytics } );
				}
			} catch ( e ) {}
		}
		if ( cfg.matomo && window._paq && typeof window._paq.push === 'function' ) {
			try {
				window._paq.push( [ categories.statistics ? 'setCookieConsentGiven' : 'forgetCookieConsentGiven' ] );
			} catch ( e2 ) {}
		}
	}

	/* ---------- WP Consent API bridge ---------- */

	function updateWpConsentApi( categories ) {
		if ( ! cfg.wpConsentApi || typeof window.wp_set_consent !== 'function' ) {
			return;
		}
		var map = cfg.wpcaMap || {};
		for ( var ourCat in map ) {
			if ( ! map.hasOwnProperty( ourCat ) ) {
				continue;
			}
			var wpType = map[ ourCat ];
			var granted = ( 'necessary' === ourCat ) ? true : !! categories[ ourCat ];
			try {
				window.wp_set_consent( wpType, granted ? 'allow' : 'deny' );
			} catch ( e ) {}
		}
	}

	/* ---------- Script activation ---------- */

	function activateScripts( categories ) {
		// The gatekeeper in <head> reads this for tags added after the choice.
		window.lynbroCcGranted = categories;
		var nodes = document.querySelectorAll( 'script[type="text/plain"][data-lynbro-cc]' );
		nodes.forEach( function ( node ) {
			var cat = node.getAttribute( 'data-lynbro-cc' );
			if ( ! categories[ cat ] ) {
				return;
			}
			var fresh = document.createElement( 'script' );
			// Copy attributes except the marker ones.
			for ( var i = 0; i < node.attributes.length; i++ ) {
				var attr = node.attributes[ i ];
				if ( 'type' === attr.name || 'data-lynbro-cc' === attr.name || 'data-src' === attr.name ) {
					continue;
				}
				fresh.setAttribute( attr.name, attr.value );
			}
			var dataSrc = node.getAttribute( 'data-src' );
			if ( dataSrc ) {
				fresh.src = dataSrc;
			} else {
				fresh.text = node.text || node.textContent || '';
			}
			node.parentNode.replaceChild( fresh, node );
		} );
	}

	/* ---------- Embeds ---------- */

	function readAllowedServices() {
		try {
			var raw = window.localStorage.getItem( ALLOW_KEY );
			return raw ? JSON.parse( raw ) : {};
		} catch ( e ) {
			return {};
		}
	}

	function rememberService( service ) {
		try {
			var list = readAllowedServices();
			list[ service ] = true;
			window.localStorage.setItem( ALLOW_KEY, JSON.stringify( list ) );
		} catch ( e ) {}
	}

	function restoreEmbed( wrapper ) {
		var tpl = wrapper.querySelector( 'template.lynbro-cc-embed__frame' );
		if ( ! tpl ) {
			return;
		}
		var frame;
		if ( tpl.content && tpl.content.firstElementChild ) {
			frame = tpl.content.firstElementChild.cloneNode( true );
		} else {
			// Fallback for browsers without <template>.content support.
			var tmp = document.createElement( 'div' );
			tmp.innerHTML = tpl.innerHTML;
			frame = tmp.firstElementChild;
		}
		if ( frame ) {
			wrapper.parentNode.replaceChild( frame, wrapper );
		}
	}

	function processEmbeds( categories ) {
		var allowed = readAllowedServices();
		var wrappers = document.querySelectorAll( '.lynbro-cc-embed[data-lynbro-cc-embed]' );
		wrappers.forEach( function ( wrapper ) {
			var service = wrapper.getAttribute( 'data-lynbro-cc-embed' );
			var cat = wrapper.getAttribute( 'data-lynbro-cc-category' );
			if ( ( cat && categories && categories[ cat ] ) || allowed[ service ] ) {
				restoreEmbed( wrapper );
			}
		} );
	}

	function bindEmbedButtons() {
		document.addEventListener( 'click', function ( e ) {
			var loadBtn = e.target.closest( '[data-lynbro-cc-embed-load]' );
			if ( ! loadBtn ) {
				return;
			}
			var wrapper = loadBtn.closest( '.lynbro-cc-embed' );
			if ( ! wrapper ) {
				return;
			}
			e.preventDefault();
			var always = wrapper.querySelector( '[data-lynbro-cc-embed-always]' );
			if ( always && always.checked ) {
				rememberService( wrapper.getAttribute( 'data-lynbro-cc-embed' ) );
			}
			restoreEmbed( wrapper );
		} );
	}

	/* ---------- Consent log (REST) ---------- */

	function logConsent( categories, method ) {
		if ( ! cfg.log || ! cfg.restUrl || ! window.fetch ) {
			return;
		}
		// Only logged-in users get a nonce; sending an empty or stale one from an
		// anonymous visitor makes WordPress reject the request itself.
		var headers = { 'Content-Type': 'application/json' };
		if ( cfg.restNonce ) {
			headers[ 'X-WP-Nonce' ] = cfg.restNonce;
		}
		try {
			window.fetch( cfg.restUrl, {
				method: 'POST',
				headers: headers,
				body: JSON.stringify( {
					consent_id: ( window.crypto && window.crypto.randomUUID ) ? window.crypto.randomUUID() : '',
					method: method,
					categories: categories,
					lang: currentLocale || cfg.lang || ''
				} ),
				credentials: 'same-origin',
				keepalive: true
			} ).catch( function () {} );
		} catch ( e ) {}
	}

	/* ---------- Aggregated, cookieless statistics (beacon) ---------- */

	// Timestamp the banner was shown, so action beacons can report time-to-action.
	var shownAt = 0;

	// Send one aggregated event via sendBeacon (non-blocking) with a fetch fallback.
	function sendStat( event, tta ) {
		if ( ! cfg.stats || ! cfg.statUrl ) {
			return;
		}
		var payload = {
			event: event,
			lang: ( navigator && navigator.language ) ? navigator.language : '',
			tta: ( typeof tta === 'number' && tta > 0 ) ? Math.round( tta ) : 0
		};
		// Logged-in users send their nonce as a query arg (sendBeacon cannot set
		// custom headers); anonymous visitors send none.
		var url = cfg.statUrl;
		var headers = { 'Content-Type': 'application/json' };
		if ( cfg.restNonce ) {
			url += ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + '_wpnonce=' + encodeURIComponent( cfg.restNonce );
			headers[ 'X-WP-Nonce' ] = cfg.restNonce;
		}

		try {
			if ( navigator && typeof navigator.sendBeacon === 'function' ) {
				var blob = new Blob( [ JSON.stringify( payload ) ], { type: 'application/json' } );
				if ( navigator.sendBeacon( url, blob ) ) {
					return;
				}
			}
		} catch ( e ) {}

		// Fallback for browsers without sendBeacon.
		if ( window.fetch ) {
			try {
				window.fetch( cfg.statUrl, {
					method: 'POST',
					headers: headers,
					body: JSON.stringify( payload ),
					credentials: 'same-origin',
					keepalive: true
				} ).catch( function () {} );
			} catch ( e2 ) {}
		}
	}

	// Map a consent method to its statistics event.
	function statEventForMethod( method ) {
		if ( 'accept' === method ) {
			return 'accept';
		}
		if ( 'reject' === method || 'gpc' === method ) {
			return 'reject';
		}
		if ( 'custom' === method ) {
			return 'settings_changed';
		}
		return '';
	}

	/* ---------- Apply / persist ---------- */

	function applyConsent( categories, method, persist ) {
		if ( cfg.preview ) {
			persist = false; // Preview (?lynbro_cc_preview): nothing is stored, logged or counted.
		}
		if ( persist ) {
			writeCookie( COOKIE, JSON.stringify( {
				v: VERSION,
				c: categories,
				m: method,
				t: Math.floor( Date.now() / 1000 )
			} ), DAYS );
		}

		updateGcm( categories );
		updateVendorSignals( categories );
		updateWpConsentApi( categories );
		activateScripts( categories );
		processEmbeds( categories );

		if ( persist ) {
			logConsent( categories, method );

			// Aggregated statistics: report the decision with time-to-action.
			var statEvent = statEventForMethod( method );
			if ( statEvent ) {
				sendStat( statEvent, shownAt ? ( Date.now() - shownAt ) : 0 );
			}
		}

		// Notify integrations.
		try {
			document.dispatchEvent( new CustomEvent( 'lynbro_cc:consent', {
				detail: { categories: categories, method: method }
			} ) );
		} catch ( e ) {
			// IE-safe fallback.
			var ev = document.createEvent( 'CustomEvent' );
			ev.initCustomEvent( 'lynbro_cc:consent', true, true, { categories: categories, method: method } );
			document.dispatchEvent( ev );
		}
	}

	/* ---------- Banner UI ---------- */

	var root, dialog, prefsPanel, saveBtn, prefsBtn, floatBtn, lastFocus;

	function isModal() {
		return root && root.classList.contains( 'lynbro-cc--center-modal' );
	}

	function focusableElements() {
		if ( ! dialog ) {
			return [];
		}
		var sel = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';
		return Array.prototype.slice.call( dialog.querySelectorAll( sel ) ).filter( function ( el ) {
			return ! el.hidden && el.offsetParent !== null;
		} );
	}

	function trapFocus( e ) {
		if ( ! isModal() || 'Tab' !== e.key ) {
			return;
		}
		var items = focusableElements();
		if ( ! items.length ) {
			return;
		}
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	}

	/* ---------- Phones: two-line description with a "Show more" toggle ---------- */

	var COMPACT_QUERY = '(max-width: 480px)';
	var descOpen = false;

	function isCompact() {
		return !! ( window.matchMedia && window.matchMedia( COMPACT_QUERY ).matches );
	}

	function moreLabel( key, fallback ) {
		var strings = TRANSLATIONS[ currentLocale ] || {};
		return strings[ key ] ? strings[ key ] : fallback;
	}

	// Show the toggle only on phones and only when the clamp really cuts the text.
	function syncMore() {
		if ( ! root ) {
			return;
		}
		var btn = root.querySelector( '.lynbro-cc__more' );
		var text = root.querySelector( '.lynbro-cc__desc-text' );
		if ( ! btn || ! text ) {
			return;
		}
		var cut = false;
		if ( isCompact() ) {
			cut = descOpen || ( text.scrollHeight - text.clientHeight > 2 );
		}
		btn.hidden = ! cut;
		btn.setAttribute( 'aria-expanded', descOpen ? 'true' : 'false' );
		btn.textContent = descOpen ? moreLabel( 'less', 'Show less' ) : moreLabel( 'more', 'Show more' );
		btn.setAttribute( 'data-lynbro-cc-text', descOpen ? 'less' : 'more' );
	}

	function toggleMore() {
		descOpen = ! descOpen;
		root.classList.toggle( 'lynbro-cc--desc-open', descOpen );
		syncMore();
		announceInset();
	}

	/* ---------- Bottom inset (suite contract: lynbro-floating-buttons/PLUGIN.md) ---------- */

	// Everything fixed to the bottom of the screen stacks instead of overlapping:
	// the cookie banner announces its height at rank 30, so the floating launcher
	// (40) sits above it, and 0 when it goes away.
	var lastInset = -1;
	var insetObserver = null;

	function bottomAnchored() {
		var c = ' ' + root.className + ' ';
		if ( c.indexOf( ' lynbro-cc--top ' ) > -1 || c.indexOf( ' lynbro-cc--center-modal ' ) > -1 ) {
			return false;
		}
		return ! ( c.indexOf( ' lynbro-cc--box ' ) > -1 && c.indexOf( ' lynbro-cc--corner-top' ) > -1 );
	}

	function announceInset() {
		var h = 0;
		if ( root && ! root.hidden && bottomAnchored() ) {
			var rect = root.getBoundingClientRect();
			if ( rect.height > 0 && rect.top > 0 ) {
				h = Math.max( 0, Math.round( window.innerHeight - rect.top ) );
			}
		}
		if ( h === lastInset ) {
			return;
		}
		lastInset = h;
		if ( window.lynbroBottom && 'function' === typeof window.lynbroBottom.set ) {
			window.lynbroBottom.set( 'cookie', h, 30 );
			return;
		}
		try {
			document.dispatchEvent( new CustomEvent( 'lynbro:bottom-inset', { detail: { id: 'cookie', height: h, rank: 30 } } ) );
		} catch ( e ) {}
	}

	function watchInset() {
		if ( ! insetObserver && root && 'function' === typeof window.ResizeObserver ) {
			insetObserver = new window.ResizeObserver( announceInset );
			insetObserver.observe( root );
		}
		window.addEventListener( 'resize', function () {
			syncMore();
			announceInset();
		} );
		announceInset();
	}

	/* The stylesheet comes in the footer (no render-blocking request in <head>).
	   Show nothing before it has loaded, so the banner never flashes unstyled;
	   after 2.5 s it is shown anyway. Consent itself is never waited for. */
	var wantBanner = false;
	function whenStyled( cb ) {
		var link = document.getElementById( 'lynbro-cookie-consent-css' );
		var sheet = null;
		try {
			sheet = link ? link.sheet : null;
		} catch ( e ) {
			sheet = true; // Cross-origin sheet (CDN): it is there.
		}
		if ( ! link || sheet ) {
			cb();
			return;
		}
		var done = false;
		var go = function () {
			if ( ! done ) {
				done = true;
				cb();
			}
		};
		link.addEventListener( 'load', go );
		link.addEventListener( 'error', go );
		window.setTimeout( go, 2500 );
	}

	function showBanner() {
		if ( ! root ) {
			return;
		}
		wantBanner = true;
		// Shared signal (html.lynbro-cc-open) while the banner waits for an answer: floating chat and contact
		// buttons step aside instead of covering it or the page under it (lynbro-floating-buttons ≥ 0.1.2).
		document.documentElement.classList.add( 'lynbro-cc-open' );
		whenStyled( function () {
			if ( wantBanner ) {
				reallyShowBanner();
			}
		} );
	}

	function reallyShowBanner() {
		lastFocus = document.activeElement;
		if ( ! shownAt ) {
			shownAt = Date.now();
		}
		root.hidden = false;
		syncMore(); // Measurable only once the banner is visible.
		// Hide the floating button while the banner/modal is open so they never
		// overlap or compete for clicks with other overlays.
		hideFloat();
		if ( isModal() ) {
			document.body.classList.add( 'lynbro-cc-modal-open' );
		}
		// Focus the dialog itself, not its first button: a ring on Decline at
		// first paint read as a pre-selected choice. Tab goes on to the buttons.
		if ( dialog ) {
			try {
				dialog.focus( { preventScroll: true } );
			} catch ( e ) {
				dialog.focus();
			}
		}
		watchInset();
	}

	function hideBanner() {
		if ( ! root ) {
			return;
		}
		wantBanner = false;
		root.hidden = true;
		document.documentElement.classList.remove( 'lynbro-cc-open' );
		announceInset(); // Height 0: the bars above may move down again.
		document.body.classList.remove( 'lynbro-cc-modal-open' );
		revealFloat();
		if ( lastFocus && typeof lastFocus.focus === 'function' ) {
			lastFocus.focus();
		}
	}

	function revealFloat() {
		if ( floatBtn ) {
			whenStyled( function () {
				if ( floatBtn && ! wantBanner ) {
					floatBtn.hidden = false;
				}
			} );
		}
	}

	function hideFloat() {
		if ( floatBtn ) {
			floatBtn.hidden = true;
		}
	}

	function togglePrefs( open ) {
		if ( ! prefsPanel ) {
			return;
		}
		prefsPanel.hidden = ! open;
		if ( saveBtn ) {
			saveBtn.hidden = ! open;
		}
		if ( prefsBtn ) {
			prefsBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			// While the choices are open the buttons are Decline, Save and Allow
			// only: "Settings" next to "Save" read as a second way to the same place.
			var hadFocus = document.activeElement === prefsBtn;
			prefsBtn.hidden = !! open;
			if ( open && hadFocus ) {
				var next = prefsPanel.querySelector( '.lynbro-cc__toggle:not([disabled])' ) || saveBtn;
				if ( next ) {
					next.focus();
				}
			}
		}
		announceInset();
	}

	function readToggles() {
		var categories = { necessary: true };
		var toggles = root.querySelectorAll( '.lynbro-cc__toggle[data-lynbro-cc-category]' );
		toggles.forEach( function ( t ) {
			var cat = t.getAttribute( 'data-lynbro-cc-category' );
			categories[ cat ] = t.disabled ? true : !! t.checked;
		} );
		return categories;
	}

	/* ---------- GPC toast ---------- */

	function showGpcToast() {
		var msg = ( cfg.i18n && cfg.i18n.gpcApplied ) ? cfg.i18n.gpcApplied : 'Global Privacy Control applied.';
		var toast = document.createElement( 'div' );
		toast.className = 'lynbro-cc-toast';
		toast.setAttribute( 'role', 'status' );
		toast.setAttribute( 'aria-live', 'polite' );
		toast.textContent = msg;
		document.body.appendChild( toast );
		// Force a frame before adding the visible class for the transition.
		window.requestAnimationFrame( function () {
			toast.classList.add( 'lynbro-cc-toast--show' );
		} );
		window.setTimeout( function () {
			toast.classList.remove( 'lynbro-cc-toast--show' );
			window.setTimeout( function () {
				if ( toast.parentNode ) {
					toast.parentNode.removeChild( toast );
				}
			}, 400 );
		}, 6000 );
	}

	/* ---------- Events ---------- */

	function bindEvents() {
		root.addEventListener( 'click', function ( e ) {
			var target = e.target.closest( '[data-lynbro-cc-action]' );
			if ( ! target ) {
				return;
			}
			var action = target.getAttribute( 'data-lynbro-cc-action' );

			if ( 'accept' === action ) {
				applyConsent( allGranted(), 'accept', true );
				hideBanner();
			} else if ( 'reject' === action || 'dns' === action ) {
				// "Do Not Sell or Share" is a full opt-out of non-essential cookies.
				applyConsent( allDenied(), 'reject', true );
				hideBanner();
			} else if ( 'more' === action ) {
				toggleMore();
			} else if ( 'prefs' === action ) {
				var willOpen = prefsPanel.hidden;
				togglePrefs( willOpen );
				if ( willOpen ) {
					sendStat( 'manage_open', shownAt ? ( Date.now() - shownAt ) : 0 );
				}
			} else if ( 'save' === action ) {
				applyConsent( readToggles(), 'custom', true );
				hideBanner();
			}
		} );

		// Re-open via shortcode/float button or API.
		document.addEventListener( 'click', function ( e ) {
			var opener = e.target.closest( '[data-lynbro-cc-open]' );
			if ( opener ) {
				e.preventDefault();
				openSettings();
			}
		} );

		// Keyboard: ESC closes (only if a choice exists); Tab is trapped in modal.
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! root.hidden && getStoredConsent() ) {
				hideBanner();
			}
			trapFocus( e );
		} );
	}

	function openSettings() {
		// Pre-fill toggles from stored consent if any.
		var stored = getStoredConsent();
		if ( stored && stored.c ) {
			var toggles = root.querySelectorAll( '.lynbro-cc__toggle[data-lynbro-cc-category]' );
			toggles.forEach( function ( t ) {
				if ( t.disabled ) {
					return;
				}
				var cat = t.getAttribute( 'data-lynbro-cc-category' );
				t.checked = !! stored.c[ cat ];
			} );
		}
		togglePrefs( true );
		showBanner();
	}

	/* ---------- Public API ---------- */

	window.LynbroCookieConsent = {
		getConsent: function () {
			var stored = getStoredConsent();
			return stored ? stored.c : null;
		},
		openSettings: openSettings,
		onChange: function ( cb ) {
			if ( typeof cb === 'function' ) {
				document.addEventListener( 'lynbro_cc:consent', function ( e ) {
					cb( e.detail );
				} );
			}
		}
	};

	/* ---------- Site look on themes without colour presets ---------- */

	function parseRgb( c ) {
		var m = /rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[,\s/]+([\d.]+%?))?\s*\)/.exec( c || '' );
		if ( ! m ) {
			return null;
		}
		var a = undefined === m[ 4 ] ? 1 : ( /%$/.test( m[ 4 ] ) ? parseFloat( m[ 4 ] ) / 100 : parseFloat( m[ 4 ] ) );
		return { r: +m[ 1 ], g: +m[ 2 ], b: +m[ 3 ], a: a };
	}

	function luminance( c ) {
		var ch = [ c.r, c.g, c.b ].map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * ch[ 0 ] + 0.7152 * ch[ 1 ] + 0.0722 * ch[ 2 ];
	}

	function contrastRatio( a, b ) {
		var x = luminance( a ), y = luminance( b );
		return ( Math.max( x, y ) + 0.05 ) / ( Math.min( x, y ) + 0.05 );
	}

	function rgb( c ) {
		return 'rgb(' + Math.round( c.r ) + ',' + Math.round( c.g ) + ',' + Math.round( c.b ) + ')';
	}

	// Of near-black and white, the one that reads best on c.
	function readable( c ) {
		var black = { r: 17, g: 17, b: 17, a: 1 }, white = { r: 255, g: 255, b: 255, a: 1 };
		return contrastRatio( black, c ) >= contrastRatio( white, c ) ? black : white;
	}

	// c moved toward black or white (whichever is farther from `against`) just
	// enough to reach 4.5:1 against it: the same hue, a shade darker or lighter.
	function pushAway( c, against ) {
		var pole = luminance( against ) > 0.18 ? { r: 0, g: 0, b: 0 } : { r: 255, g: 255, b: 255 };
		for ( var i = 0; i <= 20; i++ ) {
			var t = i / 20, m = { r: c.r + ( pole.r - c.r ) * t, g: c.g + ( pole.g - c.g ) * t, b: c.b + ( pole.b - c.b ) * t, a: 1 };
			if ( contrastRatio( m, against ) >= 4.5 ) {
				return m;
			}
		}
		return null;
	}

	// The page's own colours, fonts and primary button, as --lynbro-cc-s-* on
	// <html>. Every pair is held to WCAG AA (4.5:1); where the page's own pair
	// misses it, near-black or white takes over.
	function sampleLook() {
		var body = document.body, html = document.documentElement;
		if ( ! body ) {
			return;
		}
		var bs = getComputedStyle( body ), hs = getComputedStyle( html );
		var bg = parseRgb( bs.backgroundColor );
		if ( ! bg || bg.a < 0.5 ) {
			bg = parseRgb( hs.backgroundColor );
		}
		if ( ! bg || bg.a < 0.5 ) {
			bg = { r: 255, g: 255, b: 255, a: 1 };
		}
		var text = parseRgb( bs.color ) || readable( bg );
		if ( contrastRatio( text, bg ) < 4.5 ) {
			text = readable( bg );
		}

		var accent = null, accentText = null, radius = '';
		var buttons = document.querySelectorAll( '.wp-element-button, .wp-block-button__link, .button, button[type="submit"], input[type="submit"]' );
		for ( var i = 0; i < buttons.length && ! accent; i++ ) {
			var el = buttons[ i ];
			if ( el.closest( '#lynbro-cc-root, #lynbro-cc-float, #wpadminbar' ) || ! el.offsetParent ) {
				continue;
			}
			var s = getComputedStyle( el ), b = parseRgb( s.backgroundColor ), t = parseRgb( s.color );
			if ( b && b.a >= 0.9 && t && contrastRatio( b, bg ) >= 1.5 ) {
				accent = b;
				accentText = t;
				radius = s.borderTopLeftRadius;
			}
		}
		if ( ! accent ) {
			// No filled button on the page: an inverted button in the text colour.
			accent = text;
			accentText = bg;
		}
		if ( contrastRatio( accentText, accent ) < 4.5 ) {
			// Keep the page's button text; deepen the button colour instead.
			accent = pushAway( accent, accentText ) || accent;
			if ( contrastRatio( accentText, accent ) < 4.5 ) {
				accentText = readable( accent );
			}
		}
		// Links in the banner text use the button colour, held to 4.5:1 on the background.
		var link = contrastRatio( accent, bg ) >= 4.5 ? accent : ( pushAway( accent, bg ) || text );

		var heading = document.querySelector( 'h1, h2, h3' );
		var set = function ( name, value ) {
			html.style.setProperty( '--lynbro-cc-s-' + name, value );
		};
		set( 'bg', rgb( bg ) );
		set( 'text', rgb( text ) );
		set( 'accent', rgb( accent ) );
		set( 'accent-text', rgb( accentText ) );
		set( 'link', rgb( link ) );
		set( 'border', 'rgba(' + Math.round( text.r ) + ',' + Math.round( text.g ) + ',' + Math.round( text.b ) + ',.22)' );
		set( 'font', bs.fontFamily );
		set( 'font-display', heading ? getComputedStyle( heading ).fontFamily : bs.fontFamily );
		var px = parseFloat( radius );
		if ( ! isNaN( px ) ) {
			set( 'radius', Math.min( px, 999 ) + 'px' );
			set( 'radius-lg', Math.min( Math.max( px, 0 ), 16 ) + 'px' );
		}
	}

	// Sample now, after load (late styles) and whenever the colour scheme flips.
	function watchLook() {
		if ( ! cfg.sampleLook ) {
			return;
		}
		var again = function () {
			window.requestAnimationFrame( sampleLook );
		};
		sampleLook();
		window.addEventListener( 'load', sampleLook );
		if ( window.matchMedia ) {
			var mq = window.matchMedia( '(prefers-color-scheme: dark)' );
			if ( mq.addEventListener ) {
				mq.addEventListener( 'change', again );
			} else if ( mq.addListener ) {
				mq.addListener( again );
			}
		}
		if ( window.MutationObserver ) {
			new MutationObserver( again ).observe( document.documentElement, { attributes: true, attributeFilter: [ 'data-theme', 'class' ] } );
		}
	}

	// The colour behind an element: its own, else the first opaque ancestor's.
	function backdrop( el ) {
		for ( var n = el; n && 1 === n.nodeType; n = n.parentElement ) {
			var c = parseRgb( getComputedStyle( n ).backgroundColor );
			if ( c && c.a >= 0.9 ) {
				return c;
			}
		}
		return { r: 255, g: 255, b: 255, a: 1 };
	}

	// Text whose end colour misses 4.5:1 (WCAG AA) on what is behind it takes the
	// colour `fix( text, background )` gives.
	function holdContrast( el, fix ) {
		// Themes animate link and button colours: read the end values, not a frame
		// of the transition, and change nothing visibly while measuring.
		el.style.setProperty( 'transition', 'none', 'important' );
		el.style.removeProperty( 'color' );
		var t = parseRgb( getComputedStyle( el ).color ), b = backdrop( el );
		if ( t && contrastRatio( t, b ) < 4.5 ) {
			el.style.setProperty( 'color', rgb( fix( t, b ) ), 'important' );
		}
		void el.offsetWidth;
		el.style.removeProperty( 'transition' );
	}

	// "Cookie settings" buttons on the page (declaration page, shortcode) are
	// styled by the theme: near-black or white where its own pair fails. Links in
	// the banner text use the button colour, which is chosen to carry the button's
	// text and may be too dark on a dark banner: the same hue, a shade lighter.
	function guardContrast() {
		var i, btns = document.querySelectorAll( '.lynbro-cc-settings-btn' );
		for ( i = 0; i < btns.length; i++ ) {
			holdContrast( btns[ i ], function ( t, b ) {
				return readable( b );
			} );
		}
		var links = root ? root.querySelectorAll( '.lynbro-cc__policy, .lynbro-cc__link' ) : [];
		for ( i = 0; i < links.length; i++ ) {
			holdContrast( links[ i ], function ( t, b ) {
				return pushAway( t, b ) || readable( b );
			} );
		}
	}

	// Now, after load (late styles) and whenever the colour scheme flips.
	function watchContrast() {
		if ( ! document.querySelector( '.lynbro-cc-settings-btn, .lynbro-cc__policy, .lynbro-cc__link' ) ) {
			return;
		}
		var again = function () {
			window.requestAnimationFrame( guardContrast );
		};
		guardContrast();
		window.addEventListener( 'load', guardContrast );
		if ( window.matchMedia ) {
			var mq = window.matchMedia( '(prefers-color-scheme: dark)' );
			if ( mq.addEventListener ) {
				mq.addEventListener( 'change', again );
			} else if ( mq.addListener ) {
				mq.addListener( again );
			}
		}
		if ( window.MutationObserver ) {
			new MutationObserver( again ).observe( document.documentElement, { attributes: true, attributeFilter: [ 'data-theme', 'class' ] } );
		}
	}

	/* ---------- Init ---------- */

	/* ---------- Box only on wide screens (setting "box_from") ---------- */

	// A box in a corner suits a wide screen; below the set width the banner is the
	// bar (a bottom sheet on phones), as on every other site.
	function placeBox() {
		var from = root ? parseInt( root.getAttribute( 'data-lynbro-cc-box-from' ) || '0', 10 ) : 0;
		if ( ! from || ! window.matchMedia ) {
			return;
		}
		var mq = window.matchMedia( '(min-width: ' + from + 'px)' );
		var apply = function () {
			root.classList.toggle( 'lynbro-cc--box', mq.matches );
			root.classList.toggle( 'lynbro-cc--bottom-bar', ! mq.matches );
			if ( ! root.hidden ) {
				announceInset();
			}
		};
		apply();
		if ( mq.addEventListener ) {
			mq.addEventListener( 'change', apply );
		} else if ( mq.addListener ) {
			mq.addListener( apply );
		}
	}

	function init() {
		root = document.getElementById( 'lynbro-cc-root' );
		if ( root ) {
			watchLook();
		}
		watchContrast();
		floatBtn = document.getElementById( 'lynbro-cc-float' );

		// The page already has its own way back to the settings (a footer link
		// with data-lynbro-cc-open, as Lynbro themes print): the floating icon
		// would only cover content in a corner — on a phone, the edge of cards
		// and calculators (best-choice.dk, 19.11).
		if ( floatBtn && document.querySelector( '[data-lynbro-cc-open]:not(#lynbro-cc-float)' ) ) {
			floatBtn.parentNode.removeChild( floatBtn );
			floatBtn = null;
		}

		// Embeds and gated scripts work even without the banner root.
		bindEmbedButtons();

		if ( ! root ) {
			// No banner on this site (nothing that needs consent): the page's
			// cookie links lead to the declaration instead of opening settings.
			if ( cfg.noBanner && cfg.declarationUrl ) {
				document.addEventListener( 'click', function ( e ) {
					var opener = e.target.closest ? e.target.closest( '[data-lynbro-cc-open]' ) : null;
					if ( opener ) {
						e.preventDefault();
						window.location.href = cfg.declarationUrl;
					}
				} );
			}
			return;
		}
		dialog = root.querySelector( '.lynbro-cc__dialog' );
		prefsPanel = root.querySelector( '.lynbro-cc__categories' );
		saveBtn = root.querySelector( '.lynbro-cc__btn--save' );
		prefsBtn = root.querySelector( '.lynbro-cc__btn--prefs' );

		// Pick + apply the banner language before anything is shown (cache-safe).
		initLanguage();

		bindEvents();

		placeBox();

		// Preview: the banner shows even with a stored choice, and nothing is stored.
		if ( cfg.preview ) {
			showBanner();
			return;
		}

		var stored = getStoredConsent();
		if ( stored && stored.c ) {
			// Apply previous choice silently (no re-persist).
			applyConsent( stored.c, stored.m || 'stored', false );
			revealFloat();
			return;
		}

		// GPC: in opt-out / notice contexts, auto-apply opt-out and confirm visibly.
		if ( cfg.honorGpc && gpcSignalPresent() && ( 'opt-out' === MODE || 'notice' === MODE ) ) {
			applyConsent( allDenied(), 'gpc', true );
			revealFloat();
			showGpcToast();
			return;
		}

		if ( 'opt-out' === MODE || 'notice' === MODE ) {
			// CCPA opt-out / notice-only: trackers may run until the visitor opts out.
			applyConsent( allGranted(), 'implied', false );
			showBanner();
		} else {
			// opt-in: nothing runs until consent.
			showBanner();
		}

		// New visitor saw the banner: record one aggregated "shown" event.
		sendStat( 'shown', 0 );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
