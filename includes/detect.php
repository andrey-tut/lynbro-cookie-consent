<?php
/**
 * What the site really uses that needs consent (categories mode "auto").
 *
 * Sources:
 *  - chat: an enabled chat channel in Lynbro Floating Buttons (Chatwoot, cbot, n8n);
 *  - media: an embedded video or map in published content (YouTube, Vimeo, Google Maps …);
 *  - tags: an ad or statistics tag set in Lynbro Tags;
 *  - other plugins that print tags: Site Kit by Google, MonsterInsights, ExactMetrics,
 *    GA Google Analytics, GTM4WP, PixelYourSite, and tracker code pasted into WPCode /
 *    Insert Headers and Footers;
 *  - seen: a tracker the automatic blocker met while rendering a page.
 *
 * The result maps onto the plugin's consent categories, whose keys other plugins
 * rely on (WP Consent API, Floating Buttons):
 *   chat -> preferences, video and maps -> marketing (the embed category),
 *   ad tags -> marketing, statistics tags -> statistics.
 * In auto mode only those categories are offered; with none, no banner is shown
 * and trackers met later stay blocked until the banner appears for them.
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LYNBRO_COOKIE_CONSENT_DETECTED_OPTION' ) ) {
	define( 'LYNBRO_COOKIE_CONSENT_DETECTED_OPTION', 'lynbro_cookie_consent_detected' );
}

/**
 * Hosts of embeds that set cookies of their own, by service.
 *
 * @return array<string,string[]> service => URL fragments.
 */
function lynbro_cookie_consent_detect_media_hosts() {
	return array(
		'YouTube'     => array( 'youtube.com/embed', 'youtube-nocookie.com/embed', 'youtu.be/', 'youtube.com/watch' ),
		'Vimeo'       => array( 'player.vimeo.com', 'vimeo.com/' ),
		'Google Maps' => array( 'google.com/maps', 'maps.google.', 'goo.gl/maps' ),
		'Spotify'     => array( 'open.spotify.com/embed' ),
	);
}

/**
 * Stored detection result.
 *
 * @return array{sources:array<string,string[]>,seen:array<string,string[]>,scanned:int}
 */
function lynbro_cookie_consent_detected() {
	$raw = get_option( LYNBRO_COOKIE_CONSENT_DETECTED_OPTION, array() );
	$raw = is_array( $raw ) ? $raw : array();
	return array(
		'sources' => isset( $raw['sources'] ) && is_array( $raw['sources'] ) ? $raw['sources'] : array(),
		'seen'    => isset( $raw['seen'] ) && is_array( $raw['seen'] ) ? $raw['seen'] : array(),
		'scanned' => (int) ( $raw['scanned'] ?? 0 ),
	);
}

/**
 * Purposes found, from a detection result: chat, media, ads, statistics → services.
 *
 * Pure (testable).
 *
 * @param array $detected Detection result (sources + seen).
 * @return array<string,string[]> purpose => service names.
 */
function lynbro_cookie_consent_detect_purposes( $detected ) {
	$out = array();
	foreach ( array( (array) ( $detected['sources'] ?? array() ), (array) ( $detected['seen'] ?? array() ) ) as $group ) {
		foreach ( $group as $purpose => $services ) {
			$purpose = sanitize_key( $purpose );
			if ( ! in_array( $purpose, array( 'chat', 'media', 'ads', 'statistics' ), true ) ) {
				continue;
			}
			$out[ $purpose ] = array_values( array_unique( array_merge( $out[ $purpose ] ?? array(), array_map( 'lynbro_cookie_consent_service_name', array_map( 'strval', (array) $services ) ) ) ) );
		}
	}
	foreach ( $out as $purpose => $names ) {
		$out[ $purpose ] = array_values(
			array_filter(
				$names,
				static function ( $name ) use ( $names ) {
					foreach ( $names as $other ) {
						if ( $other !== $name && 0 === strpos( $other, $name . ' ' ) ) {
							return false; // "Google Analytics" when "Google Analytics 4" is there too.
						}
					}
					return true;
				}
			)
		);
	}
	ksort( $out );
	return $out;
}

/**
 * Consent categories for a set of purposes.
 *
 * Pure (testable).
 *
 * @param array<string,string[]> $purposes Purposes.
 * @return string[] Category keys, in the plugin's order.
 */
function lynbro_cookie_consent_detect_categories( $purposes ) {
	$map  = array(
		'chat'       => 'preferences',
		'statistics' => 'statistics',
		'media'      => 'marketing',
		'ads'        => 'marketing',
	);
	$cats = array();
	foreach ( array_keys( (array) $purposes ) as $purpose ) {
		if ( isset( $map[ $purpose ] ) ) {
			$cats[] = $map[ $purpose ];
		}
	}
	return array_values( array_intersect( array( 'preferences', 'statistics', 'marketing' ), array_unique( $cats ) ) );
}

/**
 * Look at the site now: chat channels, embeds in content, tags.
 *
 * @return array<string,string[]> purpose => services.
 */
function lynbro_cookie_consent_detect_scan_sources() {
	$found = array();

	// Chat in Lynbro Floating Buttons (only enabled chat channels in an enabled widget).
	if ( function_exists( 'lynbro_floating_buttons_settings' ) ) {
		if ( function_exists( 'lynbro_floating_buttons_settings_flush' ) ) {
			lynbro_floating_buttons_settings_flush(); // Its per-request cache would carry another site's settings across switch_to_blog().
		}
		$settings = (array) lynbro_floating_buttons_settings();
		$in_use   = array();
		foreach ( (array) ( $settings['widgets'] ?? array() ) as $w ) {
			if ( ! empty( $w['enabled'] ) ) {
				$in_use = array_merge( $in_use, (array) ( $w['channels'] ?? array() ) );
			}
		}
		$chat_types = array( 'chatwoot' => 'Chatwoot', 'cbotdk' => 'cbot.dk', 'n8n' => 'n8n chat' );
		foreach ( (array) ( $settings['channels'] ?? array() ) as $ch ) {
			$type = (string) ( $ch['type'] ?? '' );
			if ( isset( $chat_types[ $type ] ) && ! empty( $ch['enabled'] ) && in_array( $ch['id'] ?? '', $in_use, true ) ) {
				$found['chat'][] = $chat_types[ $type ];
			}
		}
	}

	// Embedded video and maps in published content (posts, pages, template parts, widgets).
	global $wpdb;
	foreach ( lynbro_cookie_consent_detect_media_hosts() as $service => $fragments ) {
		$like = array();
		$args = array();
		foreach ( $fragments as $fragment ) {
			$like[] = 'post_content LIKE %s';
			$args[] = '%' . $wpdb->esc_like( $fragment ) . '%';
		}
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','attachment') AND (" . implode( ' OR ', $like ) . ') LIMIT 1';
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- placeholders built above; one-off scan, no cache wanted.
		if ( $wpdb->get_var( $wpdb->prepare( $sql, $args ) ) ) {
			$found['media'][] = $service;
		}
	}

	// Tags set in Lynbro Tags (an ID filled in = the tag is in use).
	$tags = get_option( 'lynbro_tags_settings', array() );
	if ( is_array( $tags ) && class_exists( 'Lynbro_Tags_Registry' ) ) {
		foreach ( Lynbro_Tags_Registry::tags() as $tag => $spec ) {
			if ( '' === trim( (string) ( $tags[ $tag . '_id' ] ?? '' ) ) ) {
				continue;
			}
			$cat             = (string) ( $tags[ $tag . '_category' ] ?? ( $spec['category'] ?? 'marketing' ) );
			$purpose         = 'statistics' === $cat ? 'statistics' : 'ads';
			$found[ $purpose ][] = (string) ( $spec['label'] ?? $spec['name'] ?? $tag );
		}
	}

	$found = lynbro_cookie_consent_detect_plugin_sources( $found );

	/**
	 * Purposes found on the site (add your own source: chat, media, ads, statistics).
	 *
	 * @param array<string,string[]> $found purpose => services.
	 */
	return (array) apply_filters( 'lynbro_cookie_consent_detected_sources', $found );
}

/**
 * Is a plugin active on the current site (on its own or network-wide)?
 *
 * Read from the options, not from constants: a network-wide scan switches between
 * sites, and a plugin's code is loaded only for the site the request started on.
 *
 * @param string $file Plugin file relative to the plugins folder.
 * @return bool
 */
function lynbro_cookie_consent_detect_plugin_active( $file ) {
	if ( in_array( $file, (array) get_option( 'active_plugins', array() ), true ) ) {
		return true;
	}
	return is_multisite() && isset( ( (array) get_site_option( 'active_sitewide_plugins', array() ) )[ $file ] );
}

/**
 * Tags printed by other plugins, read from their settings: a site that runs Google
 * Analytics through Site Kit names it in the banner from the first page view, not
 * only after the blocker has met the tag (02.12: blog.best-choice.dk's first visitor
 * read "our statistics are cookie-free").
 *
 * @param array<string,string[]> $found purpose => services found so far.
 * @return array<string,string[]>
 */
function lynbro_cookie_consent_detect_plugin_sources( $found ) {
	$add = static function ( $purpose, $service ) use ( &$found ) {
		$found[ $purpose ][] = $service;
	};
	$opt = static function ( $name ) {
		$v = get_option( $name, array() );
		return is_array( $v ) ? $v : array();
	};

	// Site Kit by Google: a module prints its snippet when it is active and its "place the snippet" setting is on.
	if ( lynbro_cookie_consent_detect_plugin_active( 'google-site-kit/google-site-kit.php' ) ) {
		$modules = (array) get_option( 'googlesitekit_active_modules', array() );
		$sitekit = array(
			'analytics-4' => array( 'statistics', 'Google Analytics 4', array( 'measurementID', 'googleTagID' ) ),
			'tagmanager'  => array( 'statistics', 'Google Tag Manager', array( 'containerID', 'ampContainerID' ) ),
			'adsense'     => array( 'ads', 'Google AdSense', array( 'clientID', 'accountID' ) ),
			'ads'         => array( 'ads', 'Google Ads', array( 'conversionID' ) ),
		);
		foreach ( $sitekit as $module => $spec ) {
			if ( ! in_array( $module, $modules, true ) ) {
				continue;
			}
			$settings = $opt( 'googlesitekit_' . $module . '_settings' );
			$id       = '';
			foreach ( $spec[2] as $key ) {
				$id .= trim( (string) ( $settings[ $key ] ?? '' ) );
			}
			$snippet = 'ads' === $module ? true : ! empty( $settings['useSnippet'] );
			if ( $snippet && '' !== $id ) {
				$add( $spec[0], $spec[1] );
			}
		}
	}

	// MonsterInsights / ExactMetrics: a connected or manually entered GA ID.
	foreach ( array(
		'monsterinsights_site_profile' => array( 'google-analytics-for-wordpress/googleanalytics.php', 'google-analytics-premium/googleanalytics-premium.php' ),
		'exactmetrics_site_profile'    => array( 'google-analytics-dashboard-for-wp/gadwp.php', 'exactmetrics-premium/exactmetrics-premium.php' ),
	) as $profile_option => $files ) {
		$active = false;
		foreach ( $files as $file ) {
			$active = $active || lynbro_cookie_consent_detect_plugin_active( $file );
		}
		$profile = $opt( $profile_option );
		$ids     = implode( '', array_map( 'strval', array_intersect_key( $profile, array_flip( array( 'v4', 'manual_v4', 'ua', 'manual' ) ) ) ) );
		if ( $active && '' !== trim( $ids ) ) {
			$add( 'statistics', 'Google Analytics 4' );
		}
	}

	// GA Google Analytics (Jeff Starr).
	$gap = $opt( 'gap_options' );
	if ( lynbro_cookie_consent_detect_plugin_active( 'ga-google-analytics/ga-google-analytics.php' ) && '' !== trim( (string) ( $gap['gap_id'] ?? '' ) ) ) {
		$add( 'statistics', 'Google Analytics 4' );
	}

	// GTM4WP.
	$gtm4wp = $opt( 'gtm4wp-options' );
	if ( lynbro_cookie_consent_detect_plugin_active( 'duracelltomi-google-tag-manager/duracelltomi-google-tag-manager-for-wordpress.php' ) && '' !== trim( (string) ( $gtm4wp['gtm-code'] ?? '' ) ) ) {
		$add( 'statistics', 'Google Tag Manager' );
	}

	// PixelYourSite: its only job is the pixels.
	if ( lynbro_cookie_consent_detect_plugin_active( 'pixelyoursite/facebook-pixel-master.php' ) || lynbro_cookie_consent_detect_plugin_active( 'pixelyoursite-pro/pixelyoursite-pro.php' ) ) {
		$add( 'ads', 'Meta Pixel' );
	}

	// Tracker code pasted into WPCode / Insert Headers and Footers (global header/body/footer and active snippets).
	if ( lynbro_cookie_consent_detect_plugin_active( 'insert-headers-and-footers/ihaf.php' ) || lynbro_cookie_consent_detect_plugin_active( 'wpcode-premium/wpcode.php' ) ) {
		$code = (string) get_option( 'ihaf_insert_header', '' ) . (string) get_option( 'ihaf_insert_body', '' ) . (string) get_option( 'ihaf_insert_footer', '' );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off scan of WPCode's own post type, no cache wanted.
		foreach ( (array) $wpdb->get_col( "SELECT post_content FROM {$wpdb->posts} WHERE post_type = 'wpcode' AND post_status = 'publish' LIMIT 200" ) as $snippet ) {
			$code .= "\n" . (string) $snippet;
		}
		foreach ( lynbro_cookie_consent_detect_code_trackers( $code ) as $purpose => $services ) {
			foreach ( $services as $service ) {
				$add( $purpose, $service );
			}
		}
	}

	foreach ( $found as $purpose => $services ) {
		$found[ $purpose ] = array_values( array_unique( (array) $services ) );
	}
	return $found;
}

/**
 * Trackers in a piece of pasted code, by purpose. Pure (testable).
 *
 * @param string $code HTML/JS.
 * @return array<string,string[]> purpose => service names.
 */
function lynbro_cookie_consent_detect_code_trackers( $code ) {
	$code = strtolower( (string) $code );
	$out  = array();
	if ( '' === trim( $code ) ) {
		return $out;
	}
	foreach ( lynbro_cookie_consent_tracker_catalog() as $entry ) {
		$category = sanitize_key( (string) ( $entry['category'] ?? 'marketing' ) );
		if ( 'necessary' === $category ) {
			continue;
		}
		foreach ( (array) ( $entry['patterns'] ?? array() ) as $pattern ) {
			$pattern = strtolower( (string) $pattern );
			if ( '' !== $pattern && false !== strpos( $code, $pattern ) ) {
				$purpose           = 'statistics' === $category ? 'statistics' : ( 'preferences' === $category ? 'chat' : 'ads' );
				$out[ $purpose ][] = lynbro_cookie_consent_service_name( (string) ( $entry['name'] ?? '' ) );
				break;
			}
		}
	}
	foreach ( $out as $purpose => $services ) {
		$out[ $purpose ] = array_values( array_unique( $services ) );
	}
	return $out;
}

/**
 * A service name as the banner says it: without the catalog's bracketed detail
 * ("Google Analytics (GA4 / Universal)" → "Google Analytics"), so the text never reads
 * "Visitor statistics (Google Analytics (GA4 / Universal))". Pure (testable).
 *
 * @param string $name Catalog or detected name.
 * @return string
 */
function lynbro_cookie_consent_service_name( $name ) {
	$short = trim( (string) preg_replace( '/\s*\([^()]*\)\s*$/', '', (string) $name ) );
	return '' !== $short ? $short : trim( (string) $name );
}

/**
 * Scan now and store the result (keeps what the blocker has seen).
 *
 * @return array Detection result.
 */
function lynbro_cookie_consent_detect_scan() {
	$detected            = lynbro_cookie_consent_detected();
	$detected['sources'] = lynbro_cookie_consent_detect_scan_sources();
	$detected['scanned'] = time();
	update_option( LYNBRO_COOKIE_CONSENT_DETECTED_OPTION, $detected, true );
	return $detected;
}

/**
 * The blocker met a tracker while rendering a page: remember its purpose.
 * Written only when something new appears (at most once per purpose and service).
 *
 * @param string $category Consent category of the tracker (statistics|marketing|preferences).
 * @param string $service  Service name.
 * @return void
 */
function lynbro_cookie_consent_detect_observe( $category, $service ) {
	$purpose  = 'statistics' === $category ? 'statistics' : ( 'preferences' === $category ? 'chat' : 'ads' );
	$detected = lynbro_cookie_consent_detected();
	if ( in_array( $service, (array) ( $detected['seen'][ $purpose ] ?? array() ), true ) ) {
		return;
	}
	$detected['seen'][ $purpose ][] = (string) $service;
	update_option( LYNBRO_COOKIE_CONSENT_DETECTED_OPTION, $detected, true );

	/**
	 * Detection found something new while a page was being built (the banner text
	 * of this page is refreshed on it).
	 */
	do_action( 'lynbro_cookie_consent_detected_changed' );
}

/**
 * An embed was met while rendering (outside what the content scan finds, e.g. a
 * template or a widget): remember it in auto mode.
 *
 * @param string $service Service name.
 * @return void
 */
function lynbro_cookie_consent_detect_seen_media( $service ) {
	if ( 'auto' !== lynbro_cookie_consent_get_option( 'categories_mode', 'manual' ) ) {
		return;
	}
	$detected = lynbro_cookie_consent_detected();
	if ( in_array( $service, (array) ( $detected['seen']['media'] ?? array() ), true ) || in_array( $service, (array) ( $detected['sources']['media'] ?? array() ), true ) ) {
		return;
	}
	$detected['seen']['media'][] = $service;
	update_option( LYNBRO_COOKIE_CONSENT_DETECTED_OPTION, $detected, true );

	/** This action is documented in includes/detect.php */
	do_action( 'lynbro_cookie_consent_detected_changed' );
}

/**
 * In auto mode the offered categories are the ones found.
 *
 * @param array $options Effective settings.
 * @return array
 */
function lynbro_cookie_consent_detect_options_filter( $options ) {
	if ( 'auto' !== ( $options['categories_mode'] ?? 'manual' ) ) {
		return $options;
	}
	$purposes                  = lynbro_cookie_consent_current_purposes();
	$options['categories']     = lynbro_cookie_consent_detect_categories( $purposes );
	$options['embed_category'] = 'marketing';
	return $options;
}
add_filter( 'lynbro_cookie_consent_options', 'lynbro_cookie_consent_detect_options_filter', 10 );

/**
 * Does this site show a banner at all? Not in auto mode when nothing needs consent.
 *
 * @return bool
 */
function lynbro_cookie_consent_banner_needed() {
	$options = lynbro_cookie_consent_get_options();
	if ( 'auto' !== ( $options['categories_mode'] ?? 'manual' ) ) {
		return true;
	}
	return ! empty( $options['categories'] );
}

/**
 * Purposes for the category names and the lean texts.
 *
 * @return array<string,string[]>
 */
function lynbro_cookie_consent_current_purposes() {
	$purposes = lynbro_cookie_consent_detect_purposes( lynbro_cookie_consent_detected() );
	foreach ( lynbro_cookie_consent_preview_purposes() as $purpose => $services ) {
		$purposes[ $purpose ] = array_values( array_unique( array_merge( $purposes[ $purpose ] ?? array(), $services ) ) );
	}
	ksort( $purposes );
	return $purposes;
}

/**
 * Is this request a banner preview (?lynbro_cc_preview=chat,statistics,…)?
 *
 * For reviewing the banner's look on a site that shows none: allowed on test
 * sites (environment type other than production) and for administrators. The
 * preview changes nothing: no option is written and the visitor's choice is
 * neither stored nor logged (banner.js).
 *
 * @return bool
 */
function lynbro_cookie_consent_preview_active() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch, nothing is saved.
	if ( ! isset( $_GET['lynbro_cc_preview'] ) ) {
		return false;
	}
	$allowed = 'production' !== wp_get_environment_type();
	if ( ! $allowed && did_action( 'set_current_user' ) ) {
		$allowed = current_user_can( 'manage_options' );
	}
	/**
	 * Filter whether the banner preview is allowed on this request.
	 *
	 * @param bool $allowed Allowed.
	 */
	return (bool) apply_filters( 'lynbro_cookie_consent_preview_allowed', $allowed );
}

/**
 * The purposes a preview pretends the site uses (default: chat).
 *
 * @return array<string,string[]> purpose => services.
 */
function lynbro_cookie_consent_preview_purposes() {
	if ( ! lynbro_cookie_consent_preview_active() ) {
		return array();
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- read-only view switch, nothing is saved; isset() is checked in lynbro_cookie_consent_preview_active().
	$raw  = sanitize_text_field( wp_unslash( (string) $_GET['lynbro_cc_preview'] ) );
	$list = array_intersect( array_map( 'sanitize_key', explode( ',', $raw ) ), array( 'chat', 'media', 'ads', 'statistics' ) );
	if ( ! $list ) {
		$list = array( 'chat' );
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the page-cache convention.
	}
	$out = array();
	foreach ( $list as $purpose ) {
		$out[ $purpose ] = array( 'Preview' );
	}
	return $out;
}

/**
 * Scan again when content changes (cheap: a handful of LIKE queries).
 *
 * @param int     $post_id Post.
 * @param WP_Post $post    Post.
 * @return void
 */
function lynbro_cookie_consent_detect_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || 'publish' !== ( $post->post_status ?? '' ) ) {
		return;
	}
	if ( 'auto' === lynbro_cookie_consent_get_option( 'categories_mode', 'manual' ) ) {
		lynbro_cookie_consent_detect_scan();
	}
}
add_action( 'save_post', 'lynbro_cookie_consent_detect_on_save', 30, 2 );
add_action( 'update_option_lynbro_floating_buttons_settings', 'lynbro_cookie_consent_detect_scan' );
add_action( 'update_option_lynbro_tags_settings', 'lynbro_cookie_consent_detect_scan' );
// The very first save fires add_option_*, not update_option_*.
add_action( 'add_option_lynbro_floating_buttons_settings', 'lynbro_cookie_consent_detect_scan' );
add_action( 'add_option_lynbro_tags_settings', 'lynbro_cookie_consent_detect_scan' );
