<?php
/**
 * Ready-made texts and honest category names.
 *
 * Text preset "lean" (the default since 0.6.3): short texts that name only what
 * the site really uses. They apply where the owner has not written an own title
 * or description. Chat and/or embedded video and maps get one of four fixed
 * texts; with statistics or ad tags the description is built from sentences that
 * name those services, so it never claims more (or less) than the site does.
 * The general texts of earlier versions only come back with text_preset=classic.
 *
 * Category names follow the purpose when it is known (auto mode or the lean
 * preset): "Preferences" becomes "Chat (Chatwoot)", "Marketing" becomes
 * "Content from others (YouTube, Google Maps)" when it holds only embeds.
 * The keys stay the same, so other plugins see no change.
 *
 * The texts are English msgids translated in the plugin's .po files (da, uk and
 * the other bundled languages), so the banner shows them in the page language.
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

/**
 * Which lean description fits the purposes: chat, media, both, or none (null =
 * something else needs consent, keep the default texts).
 *
 * Pure (testable).
 *
 * @param array<string,string[]> $purposes Purposes found.
 * @return string|null 'none'|'chat'|'media'|'both'|null
 */
function lynbro_cookie_consent_lean_variant( $purposes ) {
	$keys = array_keys( (array) $purposes );
	if ( array_diff( $keys, array( 'chat', 'media' ) ) ) {
		return null;
	}
	$chat  = in_array( 'chat', $keys, true );
	$media = in_array( 'media', $keys, true );
	if ( $chat && $media ) {
		return 'both';
	}
	if ( $chat ) {
		return 'chat';
	}
	return $media ? 'media' : 'none';
}

/**
 * The lean texts (English msgids; translated through the .po files).
 *
 * @param string $variant none|chat|media|both.
 * @return array<string,string>
 */
function lynbro_cookie_consent_lean_texts( $variant ) {
	$desc = array(
		'none'  => __( 'We only use cookies that the site needs to work and to remember your choices (such as language). Our visitor statistics are cookie-free and store nothing on your device. We do not use cookies for marketing or to follow you across other sites.', 'lynbro-cookie-consent' ),
		'chat'  => __( 'The site works without cookies beyond the necessary ones. If you want to use the chat, the provider sets its own cookies — only if you say yes. Our statistics are cookie-free.', 'lynbro-cookie-consent' ),
		'media' => __( 'The site works without cookies beyond the necessary ones. If you want to watch videos and maps, the provider sets its own cookies — only if you say yes. Our statistics are cookie-free.', 'lynbro-cookie-consent' ),
		'both'  => __( 'The site works without cookies beyond the necessary ones. If you want to use the chat or watch videos and maps, the provider sets its own cookies — only if you say yes. Our statistics are cookie-free.', 'lynbro-cookie-consent' ),
	);
	return array(
		'title'       => __( 'Cookies on this site', 'lynbro-cookie-consent' ),
		'description' => $desc[ $variant ] ?? $desc['none'],
		'accept'      => __( 'Allow', 'lynbro-cookie-consent' ),
		'reject'      => __( 'Decline', 'lynbro-cookie-consent' ),
		'prefs'       => __( 'Settings', 'lynbro-cookie-consent' ),
	);
}

/**
 * Category names and descriptions by purpose.
 *
 * Each text is given as parts (see lynbro_cookie_consent_join_parts()), so a
 * name with a service list in it is still translated.
 *
 * @param array<string,string[]> $purposes Purposes found.
 * @return array<string,array<int,array{0:string,1:string}>> catalog key => parts.
 */
function lynbro_cookie_consent_purpose_category_parts( $purposes ) {
	$out  = array();
	$list = static function ( $services ) {
		return implode( ', ', array_map( 'strval', (array) $services ) );
	};
	if ( ! empty( $purposes['chat'] ) ) {
		/* translators: %s: chat services, e.g. "Chatwoot". */
		$out['cat_preferences_label'] = array( array( __( 'Chat (%s)', 'lynbro-cookie-consent' ), $list( $purposes['chat'] ) ) );
		$out['cat_preferences_desc']  = array( array( __( 'The chat is run by an outside provider. It loads, and sets the provider\'s cookies, only when you allow it.', 'lynbro-cookie-consent' ), '' ) );
	}
	if ( ! empty( $purposes['statistics'] ) ) {
		/* translators: %s: statistics services, e.g. "Google Analytics". */
		$out['cat_statistics_label'] = array( array( __( 'Statistics (%s)', 'lynbro-cookie-consent' ), $list( $purposes['statistics'] ) ) );
		$out['cat_statistics_desc']  = array( array( __( 'Counts visits and how the site is used. The provider loads, and sets its cookies, only when you allow it.', 'lynbro-cookie-consent' ), '' ) );
	}
	if ( ! empty( $purposes['ads'] ) ) {
		/* translators: %s: advertising and embedded-content services. */
		$out['cat_marketing_label'] = array( array( __( 'Advertising and content from others (%s)', 'lynbro-cookie-consent' ), $list( array_merge( (array) $purposes['ads'], (array) ( $purposes['media'] ?? array() ) ) ) ) );
		$out['cat_marketing_desc']  = array( array( __( 'Advertising services measure and show ads; videos and maps come from their providers. They load, and set their cookies, only when you allow them.', 'lynbro-cookie-consent' ), '' ) );
	} elseif ( ! empty( $purposes['media'] ) ) {
		/* translators: %s: embedded-content services, e.g. "YouTube, Google Maps". */
		$out['cat_marketing_label'] = array( array( __( 'Content from others (video, maps) — %s', 'lynbro-cookie-consent' ), $list( $purposes['media'] ) ) );
		$out['cat_marketing_desc']  = array( array( __( 'Videos and maps come from their providers, who set their own cookies. They load only when you allow them; until then you see a placeholder.', 'lynbro-cookie-consent' ), '' ) );
	}
	return $out;
}

/**
 * Is the lean preset on? It is the default: '' (sites saved before 0.6.3) counts
 * as lean, only an explicit 'classic' turns it off.
 *
 * @return bool
 */
function lynbro_cookie_consent_lean_on() {
	return 'classic' !== (string) lynbro_cookie_consent_get_option( 'text_preset', 'lean' );
}

/**
 * The lean description as sentences, each an English msgid with an optional
 * service list, so every sentence is translated on its own.
 *
 * Pure (testable).
 *
 * @param array<string,string[]> $purposes Purposes found.
 * @return array<int,array{0:string,1:string}> [ msgid, services or '' ].
 */
function lynbro_cookie_consent_lean_description_parts( $purposes ) {
	$purposes = (array) $purposes;
	$variant  = lynbro_cookie_consent_lean_variant( $purposes );
	if ( null !== $variant ) {
		return array( array( lynbro_cookie_consent_lean_texts( $variant )['description'], '' ) );
	}

	$parts = array( array( __( 'The site works without cookies beyond the necessary ones.', 'lynbro-cookie-consent' ), '' ) );
	$chat  = ! empty( $purposes['chat'] );
	$media = ! empty( $purposes['media'] );
	if ( $chat && $media ) {
		$parts[] = array( __( 'If you want to use the chat or watch videos and maps, the provider sets its own cookies — only if you say yes.', 'lynbro-cookie-consent' ), '' );
	} elseif ( $chat ) {
		$parts[] = array( __( 'If you want to use the chat, the provider sets its own cookies — only if you say yes.', 'lynbro-cookie-consent' ), '' );
	} elseif ( $media ) {
		$parts[] = array( __( 'If you want to watch videos and maps, the provider sets its own cookies — only if you say yes.', 'lynbro-cookie-consent' ), '' );
	}
	if ( ! empty( $purposes['statistics'] ) ) {
		/* translators: %s: statistics services, e.g. "Google Analytics". */
		$parts[] = array( __( 'Visitor statistics (%s) set cookies only if you allow them.', 'lynbro-cookie-consent' ), implode( ', ', array_map( 'strval', $purposes['statistics'] ) ) );
	}
	if ( ! empty( $purposes['ads'] ) ) {
		/* translators: %s: advertising services, e.g. "Meta Pixel". */
		$parts[] = array( __( 'Advertising services (%s) set cookies only if you allow them.', 'lynbro-cookie-consent' ), implode( ', ', array_map( 'strval', $purposes['ads'] ) ) );
	}
	return $parts;
}

/**
 * Join description parts, each translated by $translate first.
 *
 * @param array<int,array{0:string,1:string}> $parts     Parts.
 * @param callable|null                       $translate msgid => text; null = English.
 * @return string
 */
function lynbro_cookie_consent_join_parts( $parts, $translate = null ) {
	$out = array();
	foreach ( (array) $parts as $part ) {
		$text  = $translate ? (string) call_user_func( $translate, (string) $part[0] ) : (string) $part[0];
		$out[] = '' !== (string) $part[1] ? sprintf( $text, (string) $part[1] ) : $text;
	}
	return implode( ' ', $out );
}

/**
 * A lean text for this site ('' when the preset is classic).
 *
 * @param string $key title|description|accept|reject|prefs.
 * @return string English text.
 */
function lynbro_cookie_consent_lean_text( $key ) {
	if ( ! lynbro_cookie_consent_lean_on() ) {
		return '';
	}
	$purposes = lynbro_cookie_consent_current_purposes();
	if ( 'description' === $key ) {
		return lynbro_cookie_consent_join_parts( lynbro_cookie_consent_lean_description_parts( $purposes ) );
	}
	return (string) ( lynbro_cookie_consent_lean_texts( 'none' )[ $key ] ?? '' );
}

/**
 * Put the lean texts and the purpose names into the string catalog (as the
 * English defaults, so per-language overrides and the .po files still apply).
 *
 * @param array $catalog Catalog.
 * @return array
 */
function lynbro_cookie_consent_presets_catalog( $catalog ) {
	$options  = lynbro_cookie_consent_get_options();
	$lean     = lynbro_cookie_consent_lean_on();
	$auto     = 'auto' === ( $options['categories_mode'] ?? 'manual' );
	if ( ! $lean && ! $auto ) {
		return $catalog;
	}
	$purposes = lynbro_cookie_consent_current_purposes();

	foreach ( lynbro_cookie_consent_purpose_category_parts( $purposes ) as $key => $parts ) {
		if ( isset( $catalog[ $key ] ) ) {
			$catalog[ $key ]['default'] = lynbro_cookie_consent_join_parts( $parts );
			$catalog[ $key ]['parts']   = $parts;
		}
	}

	if ( $lean ) {
		foreach ( lynbro_cookie_consent_lean_texts( 'none' ) as $key => $text ) {
			if ( 'title' === $key || 'description' === $key ) {
				continue; // Come through get_title() / get_description(), where the owner's own text wins.
			}
			if ( isset( $catalog[ $key ] ) ) {
				$catalog[ $key ]['default'] = $text;
			}
		}
		// A description built from several sentences is not one msgid: give the
		// translator its parts (lynbro_cookie_consent_strings_for_locale()).
		$own = trim( (string) ( $options['description'] ?? '' ) );
		if ( '' === $own && isset( $catalog['description'] ) ) {
			$parts = lynbro_cookie_consent_lean_description_parts( $purposes );
			if ( count( $parts ) > 1 || '' !== $parts[0][1] ) {
				$catalog['description']['parts'] = $parts;
			}
		}
	}
	return $catalog;
}
add_filter( 'lynbro_cookie_consent_string_catalog', 'lynbro_cookie_consent_presets_catalog' );

/**
 * A string in the page language, from the plugin's bundled .mo files (WordPress
 * loads only language packs from wordpress.org, not the files in the plugin, so
 * the banner reads them itself — see lynbro_cookie_consent_strings_for_locale()).
 *
 * @param string $text English text (already passed through __() for extraction).
 * @return string
 */
function lynbro_cookie_consent_tr( $text ) {
	static $mos = array();
	$locale = function_exists( 'lynbro_cookie_consent_current_locale' ) ? lynbro_cookie_consent_current_locale() : determine_locale();
	if ( 'en_US' === $locale || '' === $locale ) {
		return $text;
	}
	if ( ! array_key_exists( $locale, $mos ) ) {
		$mos[ $locale ] = null;
		$basename       = 'lynbro-cookie-consent-' . $locale . '.mo';
		$candidates     = array( LYNBRO_COOKIE_CONSENT_DIR . 'languages/' . $basename );
		if ( defined( 'WP_LANG_DIR' ) ) {
			$candidates[] = trailingslashit( WP_LANG_DIR ) . 'plugins/' . $basename;
		}
		foreach ( $candidates as $file ) {
			if ( is_readable( $file ) ) {
				if ( ! class_exists( 'MO' ) ) {
					require_once ABSPATH . WPINC . '/pomo/mo.php';
				}
				$mo = new MO();
				if ( $mo->import_from_file( $file ) ) {
					$mos[ $locale ] = $mo;
					break;
				}
			}
		}
	}
	return $mos[ $locale ] ? (string) $mos[ $locale ]->translate( $text ) : $text;
}

/**
 * [lynbro_cookie_declaration]: what the site stores on the visitor's device and
 * why, in the page language. With nothing that needs consent it is the short
 * "only necessary cookies" text; otherwise it lists the services found and adds
 * a button that opens the settings.
 *
 * @return string HTML.
 */
function lynbro_cookie_consent_declaration_shortcode() {
	$purposes = lynbro_cookie_consent_current_purposes();
	$scope    = lynbro_cookie_consent_cookie_scope();
	$variant  = lynbro_cookie_consent_lean_variant( $purposes );

	$html  = '<div class="lynbro-cc-declaration">';
	// Ad or statistics tags on the site: the "no marketing cookies" text would be
	// untrue, so a neutral introduction is used and the list below says what runs.
	$intro = null === $variant
		? __( 'This page lists what the site stores on your device and why. Cookies from outside services are set only after you allow them.', 'lynbro-cookie-consent' )
		: lynbro_cookie_consent_lean_texts( $variant )['description'];
	$html .= '<p>' . esc_html( lynbro_cookie_consent_tr( $intro ) ) . '</p>';

	$html .= '<h2>' . esc_html( lynbro_cookie_consent_tr( __( 'Necessary', 'lynbro-cookie-consent' ) ) ) . '</h2><ul>';
	$html .= '<li><code>' . esc_html( $scope['name'] ) . '</code> — ' . esc_html( lynbro_cookie_consent_tr( __( 'remembers your cookie choice; set only when you make one.', 'lynbro-cookie-consent' ) ) ) . '</li>';
	$html .= '<li><code>lynbro_lang</code> — ' . esc_html( lynbro_cookie_consent_tr( __( 'remembers the language you chose; set only when you pick one.', 'lynbro-cookie-consent' ) ) ) . '</li>';
	$html .= '</ul>';

	$names = array(
		'chat'       => lynbro_cookie_consent_tr( __( 'Chat', 'lynbro-cookie-consent' ) ),
		'media'      => lynbro_cookie_consent_tr( __( 'Content from others (video, maps)', 'lynbro-cookie-consent' ) ),
		'ads'        => lynbro_cookie_consent_tr( __( 'Marketing', 'lynbro-cookie-consent' ) ),
		'statistics' => lynbro_cookie_consent_tr( __( 'Statistics', 'lynbro-cookie-consent' ) ),
	);
	$any = false;
	foreach ( $names as $purpose => $name ) {
		if ( empty( $purposes[ $purpose ] ) ) {
			continue;
		}
		$any   = true;
		$html .= '<h2>' . esc_html( $name ) . '</h2><p>' . esc_html( implode( ', ', $purposes[ $purpose ] ) ) . ' — ' . esc_html( lynbro_cookie_consent_tr( __( 'only after you allow it.', 'lynbro-cookie-consent' ) ) ) . '</p>';
	}
	if ( $any ) {
		$html .= '<p><button type="button" class="lynbro-cc-settings-btn wp-element-button" data-lynbro-cc-open="1">' . esc_html( lynbro_cookie_consent_tr( __( 'Cookie settings', 'lynbro-cookie-consent' ) ) ) . '</button></p>';
	}
	$html .= '</div>';
	return $html;
}

/**
 * Register the declaration shortcode.
 *
 * @return void
 */
function lynbro_cookie_consent_register_declaration_shortcode() {
	add_shortcode( 'lynbro_cookie_declaration', 'lynbro_cookie_consent_declaration_shortcode' );
}
add_action( 'init', 'lynbro_cookie_consent_register_declaration_shortcode' );

/**
 * Create (or find) the declaration page on this site, one per language when
 * Lynbro Translate is active, link the copies, and store the page in the
 * site's settings. Existing pages are reused, never duplicated, and a draft
 * is published.
 *
 * @param string $title Page title (default language).
 * @return int Page ID in the default language, 0 on failure.
 */
function lynbro_cookie_consent_ensure_declaration_page( $title = 'Cookies' ) {
	$content = '<!-- wp:shortcode -->[lynbro_cookie_declaration]<!-- /wp:shortcode -->';
	$find    = static function ( $slug ) {
		$found = get_posts(
			array(
				'post_type'      => 'page',
				'name'           => $slug,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 20,
				'fields'         => 'ids',
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- the page is looked up in every language (Polylang/WPML filter queries by the current one).
				'suppress_filters' => true,
			)
		);
		foreach ( $found as $id ) {
			if ( false !== strpos( (string) get_post_field( 'post_content', $id ), 'lynbro_cookie_declaration' ) ) {
				return (int) $id;
			}
		}
		return 0;
	};
	// A page kept as a draft (e.g. waiting for the owner's go) is published now:
	// this function is what publishes the declaration.
	$publish = static function ( $id ) {
		if ( $id && 'publish' !== get_post_status( $id ) ) {
			wp_update_post(
				array(
					'ID'          => (int) $id,
					'post_status' => 'publish',
				)
			);
		}
	};
	$make = static function ( $page_title, $slug ) use ( $content ) {
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page_title,
				'post_name'    => $slug,
				'post_content' => $content,
			),
			true
		);
		return is_wp_error( $id ) ? 0 : (int) $id;
	};

	$main = (int) lynbro_cookie_consent_get_option( 'declaration_page', 0 );
	if ( ! $main || 'page' !== get_post_type( $main ) ) {
		$main = $find( 'cookies' );
	}
	if ( ! $main ) {
		$main = $make( $title, 'cookies' );
	}
	if ( ! $main ) {
		return 0;
	}
	$publish( $main );

	// One copy per language (Lynbro Translate), linked as translations.
	if ( function_exists( 'lynbro_translate_languages' ) && function_exists( 'lynbro_translate_save_post_translations' ) && function_exists( 'lynbro_translate_is_multilingual' ) && lynbro_translate_is_multilingual() ) {
		$default      = lynbro_translate_default_language();
		$translations = function_exists( 'lynbro_translate_get_post_translations' ) ? (array) lynbro_translate_get_post_translations( $main ) : array();
		lynbro_translate_set_post_language( $main, $default );
		$translations[ $default ] = $main;
		$titles = array( 'uk' => 'Cookie' );
		foreach ( array_keys( lynbro_translate_languages() ) as $lang ) {
			if ( isset( $translations[ $lang ] ) ) {
				$publish( $translations[ $lang ] );
				continue;
			}
			$copy = $make( $titles[ $lang ] ?? $title, 'cookies-' . $lang );
			if ( $copy ) {
				lynbro_translate_set_post_language( $copy, $lang );
				$translations[ $lang ] = $copy;
			}
		}
		lynbro_translate_save_post_translations( $translations );
	}

	// Site-only setting, stored in the site's own settings.
	$stored = get_option( LYNBRO_COOKIE_CONSENT_OPTION, array() );
	$stored = is_array( $stored ) ? $stored : array();
	if ( (int) ( $stored['declaration_page'] ?? 0 ) !== $main ) {
		$stored['declaration_page'] = $main;
		remove_filter( 'pre_update_option_' . LYNBRO_COOKIE_CONSENT_OPTION, 'lynbro_cookie_consent_network_strip_inherited', 20 );
		update_option( LYNBRO_COOKIE_CONSENT_OPTION, $stored );
		add_filter( 'pre_update_option_' . LYNBRO_COOKIE_CONSENT_OPTION, 'lynbro_cookie_consent_network_strip_inherited', 20 );
	}
	return $main;
}

/**
 * The Lynbro Direction theme's footer "Cookie policy" link points at this
 * site's own declaration once it is published (one cookie page per site, in
 * the visitor's language). Return false from
 * `lynbro_cookie_consent_theme_footer_link` to keep the theme's link.
 *
 * @param array $company Company data from the theme (legal links per language).
 * @return array
 */
function lynbro_cookie_consent_direction_footer_link( $company ) {
	if ( ! is_array( $company ) || empty( $company['legal'] ) || ! is_array( $company['legal'] ) || ! apply_filters( 'lynbro_cookie_consent_theme_footer_link', true ) ) {
		return $company;
	}
	$url = function_exists( 'lynbro_cookie_consent_declaration_url' ) ? lynbro_cookie_consent_declaration_url() : '';
	if ( '' === $url ) {
		return $company;
	}
	foreach ( $company['legal'] as $lang => $links ) {
		if ( is_array( $links ) ) {
			$company['legal'][ $lang ]['cookies'] = $url;
		}
	}
	return $company;
}
add_filter( 'lynbro_direction_company', 'lynbro_cookie_consent_direction_footer_link' );
