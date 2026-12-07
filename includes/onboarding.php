<?php
/**
 * Onboarding & engagement (Wave D, deliberately gentle — no admin spam).
 *
 * A "Settings" link in the plugin row on the Plugins screen. The one review
 * request comes from the shared Lynbro core, on this plugin's own screen.
 *
 * Nothing is printed through admin notices and activation does not navigate
 * anywhere: the dashboard belongs to the site owner, so everything this plugin
 * has to say is said on its own page.
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add a "Settings" action link to the plugin row.
 *
 * @param array<int,string> $links Existing action links.
 * @return array<int,string>
 */
function lynbro_cookie_consent_action_links( $links ) {
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin.php?page=lynbro-cookie-consent' ) ),
		esc_html__( 'Settings', 'lynbro-cookie-consent' )
	);
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( LYNBRO_COOKIE_CONSENT_FILE ), 'lynbro_cookie_consent_action_links' );

/**
 * Record when the plugin was first activated (used to delay the review panel).
 * Called from the activation hook in the main plugin file.
 *
 * @param bool $network_wide Whether activation is network-wide (unused).
 * @return void
 */
function lynbro_cookie_consent_onboarding_activate( $network_wide = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- kept for the activation hook signature.
	if ( ! get_option( 'lynbro_cookie_consent_activated_at' ) ) {
		add_option( 'lynbro_cookie_consent_activated_at', time(), '', false );
	}
}

/**
 * Send the old Settings → Cookie Consent address to the new one.
 *
 * The page moved into the shared "Lynbro" menu. Bookmarks, support answers and
 * the screenshots in our own readme all still point at options-general.php,
 * where WordPress would answer with "you are not allowed to access this page" —
 * which is both untrue and unhelpful.
 *
 * @return void
 */
function lynbro_cookie_consent_redirect_legacy_settings_url() {
	global $pagenow;

	if ( 'options-general.php' !== $pagenow ) {
		return;
	}
	// Read-only navigation check on a GET address; nothing is changed here.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'lynbro-cookie-consent' !== $page ) {
		return;
	}

	wp_safe_redirect( admin_url( 'admin.php?page=lynbro-cookie-consent' ), 301 );
	exit;
}
add_action( 'admin_init', 'lynbro_cookie_consent_redirect_legacy_settings_url' );

/**
 * Carry an old "don't ask again" answer over to the shared review prompt.
 *
 * Earlier versions drew their own review request and stored the answer in
 * lynbro_cookie_consent_review_dismissed. The one review request now comes from the shared Lynbro
 * core, so a user who said "no" before is recorded as "never" in the core's
 * per-user state and is not asked again.
 *
 * @return void
 */
function lynbro_cookie_consent_migrate_review_dismissal() {
	$user_id = get_current_user_id();
	if ( ! $user_id || ! class_exists( 'Lynbro_Core_Feedback' ) ) {
		return;
	}
	if ( ! get_user_meta( $user_id, 'lynbro_cookie_consent_review_dismissed', true ) ) {
		return;
	}
	$state = get_user_meta( $user_id, Lynbro_Core_Feedback::USER_META, true );
	$state = Lynbro_Core_Feedback::apply_answer( $state, 'lynbro-cookie-consent', 'never', time() );
	update_user_meta( $user_id, Lynbro_Core_Feedback::USER_META, $state );
	delete_user_meta( $user_id, 'lynbro_cookie_consent_review_dismissed' );
}
add_action( 'admin_init', 'lynbro_cookie_consent_migrate_review_dismissal' );
