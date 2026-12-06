<?php
/**
 * Search title and meta description for the cookie declaration pages.
 *
 * Every copy of the declaration page was titled «Cookies», so the da and en
 * copies shared one <title> and none had a meta description. The page now gets
 * a title and a description in its own language, said through the SEO plugin
 * that prints the head (Lynbro SEO Schema's lynbro_seo_title and
 * lynbro_seo_description filters), so there is one tag of each. On a site with
 * no SEO plugin at all the plugin prints them itself; next to any other SEO
 * plugin it steps aside. A title or description the owner typed on the page in
 * Lynbro SEO Schema always wins.
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

/**
 * The declaration page this request shows, if it shows one.
 *
 * @param WP_Post|null $post Post to test; the queried page when null.
 * @return WP_Post|null
 */
function lynbro_cookie_consent_seo_declaration_post( $post = null ) {
	if ( null === $post ) {
		if ( ! is_singular( 'page' ) ) {
			return null;
		}
		$post = get_queried_object();
	}
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return null;
	}
	return false !== strpos( (string) $post->post_content, '[lynbro_cookie_declaration' ) ? $post : null;
}

/**
 * Whether the site uses cookies beyond the necessary ones (chat, media,
 * statistics, marketing): the same test the declaration uses to show its
 * settings button.
 *
 * @return bool
 */
function lynbro_cookie_consent_seo_has_optional() {
	$purposes = function_exists( 'lynbro_cookie_consent_current_purposes' ) ? (array) lynbro_cookie_consent_current_purposes() : array();
	$any      = false;
	foreach ( array( 'chat', 'media', 'ads', 'statistics' ) as $purpose ) {
		if ( ! empty( $purposes[ $purpose ] ) ) {
			$any = true;
			break;
		}
	}
	/**
	 * Whether the declaration page's description says the site also has
	 * optional cookies (set only after consent).
	 *
	 * @param bool $any Detected from the site's services.
	 */
	return (bool) apply_filters( 'lynbro_cookie_consent_seo_has_optional', $any );
}

/**
 * The declaration page's title in the page's language.
 *
 * @return string
 */
function lynbro_cookie_consent_seo_title() {
	$site = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	/* translators: %s: site name. The search title of the cookie declaration page. */
	$tpl = lynbro_cookie_consent_tr( __( 'Cookie declaration – %s', 'lynbro-cookie-consent' ) );
	return '' === $site ? trim( (string) strtok( $tpl, '–' ) ) : sprintf( $tpl, $site );
}

/**
 * The declaration page's meta description in the page's language: what the
 * page really says (only necessary cookies, or necessary cookies without
 * consent and the rest only after it).
 *
 * @return string
 */
function lynbro_cookie_consent_seo_description() {
	$site = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	if ( lynbro_cookie_consent_seo_has_optional() ) {
		/* translators: %s: site name. Meta description of the cookie declaration page when the site also has optional cookies (chat, video, statistics …). Keep it 105-115 characters without the site name. */
		$tpl = lynbro_cookie_consent_tr( __( 'Which cookies %s uses, why, and how to change your consent. Without your consent, only necessary cookies are set.', 'lynbro-cookie-consent' ) );
	} else {
		/* translators: %s: site name. Meta description of the cookie declaration page when the site sets only necessary cookies. Keep it 105-115 characters without the site name. */
		$tpl = lynbro_cookie_consent_tr( __( 'Which cookies %s uses and why: only necessary ones that remember your cookie choice and language, set when you choose.', 'lynbro-cookie-consent' ) );
	}
	$desc = sprintf( $tpl, '' === $site ? wp_parse_url( home_url(), PHP_URL_HOST ) : $site );
	// A very long site name: cut at a word so the snippet ends cleanly.
	if ( mb_strlen( $desc ) > 160 ) {
		$desc = mb_substr( $desc, 0, 159 );
		$desc = rtrim( mb_substr( $desc, 0, (int) mb_strrpos( $desc, ' ' ) ), " ,.:;" ) . '…';
	}
	return $desc;
}

/**
 * Whether the owner typed this field on the page in Lynbro SEO Schema.
 *
 * @param WP_Post $post  Page.
 * @param string  $field `title` or `desc`.
 * @return bool
 */
function lynbro_cookie_consent_seo_owner_set( $post, $field ) {
	$value = get_post_meta( $post->ID, '_lynbro_seo_' . $field, true );
	return is_string( $value ) && '' !== trim( $value );
}

/**
 * Lynbro SEO Schema: the declaration page's title.
 *
 * @param string $title   Resolved title.
 * @param object $context Lynbro_SEO_Context.
 * @return string
 */
function lynbro_cookie_consent_seo_filter_title( $title, $context = null ) {
	$post = ( is_object( $context ) && isset( $context->type, $context->post ) && 'singular' === $context->type ) ? lynbro_cookie_consent_seo_declaration_post( $context->post ) : null;
	if ( ! $post || lynbro_cookie_consent_seo_owner_set( $post, 'title' ) ) {
		return $title;
	}
	return lynbro_cookie_consent_seo_title();
}
add_filter( 'lynbro_seo_title', 'lynbro_cookie_consent_seo_filter_title', 10, 2 );

/**
 * Lynbro SEO Schema: the declaration page's meta description.
 *
 * @param string $desc    Resolved description.
 * @param object $context Lynbro_SEO_Context.
 * @return string
 */
function lynbro_cookie_consent_seo_filter_description( $desc, $context = null ) {
	$post = ( is_object( $context ) && isset( $context->type, $context->post ) && 'singular' === $context->type ) ? lynbro_cookie_consent_seo_declaration_post( $context->post ) : null;
	if ( ! $post || lynbro_cookie_consent_seo_owner_set( $post, 'desc' ) ) {
		return $desc;
	}
	return lynbro_cookie_consent_seo_description();
}
add_filter( 'lynbro_seo_description', 'lynbro_cookie_consent_seo_filter_description', 10, 2 );

/**
 * Whether an SEO plugin prints the head (then it owns title and description).
 *
 * @return bool
 */
function lynbro_cookie_consent_seo_plugin_active() {
	$active = class_exists( 'Lynbro_SEO_Meta' ) || defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'SLIM_SEO_VER' );
	/**
	 * Whether an SEO plugin owns the head. When false, the declaration page's
	 * title and meta description are printed by this plugin.
	 *
	 * @param bool $active Detected.
	 */
	return (bool) apply_filters( 'lynbro_cookie_consent_seo_plugin_active', $active );
}

/**
 * No SEO plugin: the declaration page's document title.
 *
 * @param string $title Title so far ('' lets core build it).
 * @return string
 */
function lynbro_cookie_consent_seo_document_title( $title ) {
	if ( lynbro_cookie_consent_seo_plugin_active() || ! lynbro_cookie_consent_seo_declaration_post() ) {
		return $title;
	}
	// Core prints this as it is.
	return esc_html( lynbro_cookie_consent_seo_title() );
}
add_filter( 'pre_get_document_title', 'lynbro_cookie_consent_seo_document_title', 20 );

/**
 * No SEO plugin: the declaration page's meta description.
 *
 * @return void
 */
function lynbro_cookie_consent_seo_head() {
	if ( lynbro_cookie_consent_seo_plugin_active() || ! lynbro_cookie_consent_seo_declaration_post() ) {
		return;
	}
	printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( lynbro_cookie_consent_seo_description() ) );
}
add_action( 'wp_head', 'lynbro_cookie_consent_seo_head', 2 );
