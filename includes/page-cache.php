<?php
/**
 * Page caches: visitors see a changed banner right away.
 *
 * The banner is printed into the page, so a page cache keeps serving the old
 * design, position and texts to everybody who is not signed in until the
 * stored page expires. The site owner is signed in, gets fresh pages, and sees
 * nothing wrong. So the page cache is cleared after every change of the
 * settings, and the settings screen compares the home page as a visitor gets it
 * with the saved settings (that also finds hosting caches and CDNs, which no
 * plugin can clear for everybody).
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

/**
 * Short fingerprint of the saved settings, printed on the banner.
 *
 * Built from the stored values only, so it is the same for every visitor and
 * every language. Salted: it tells nothing about the settings.
 *
 * @return string 10 hex characters.
 */
function lynbro_cookie_consent_settings_rev() {
	$parts = array(
		get_option( LYNBRO_COOKIE_CONSENT_OPTION, array() ),
		get_option( LYNBRO_COOKIE_CONSENT_LANG_OPTION, array() ),
		is_multisite() ? get_site_option( LYNBRO_COOKIE_CONSENT_NETWORK_OPTION, array() ) : array(),
	);
	return substr( hash_hmac( 'sha256', (string) wp_json_encode( $parts ), wp_salt( 'nonce' ) ), 0, 10 );
}

/**
 * The active page caches this plugin knows how to clear.
 *
 * @return array<string,callable> Name => function that clears the cache of the current site.
 */
function lynbro_cookie_consent_page_caches() {
	$caches = array();

	if ( function_exists( 'rocket_clean_domain' ) ) {
		$caches['WP Rocket'] = 'rocket_clean_domain';
	}
	if ( has_action( 'litespeed_purge_all' ) ) {
		$caches['LiteSpeed Cache'] = static function () {
			do_action( 'litespeed_purge_all', 'Lynbro Cookie Consent' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
		};
	}
	if ( function_exists( 'w3tc_flush_posts' ) ) {
		$caches['W3 Total Cache'] = static function () {
			w3tc_flush_posts();
		};
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		$caches['WP Super Cache'] = static function () {
			wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
		};
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		$caches['WP Fastest Cache'] = static function () {
			wpfc_clear_all_cache();
		};
	}
	if ( function_exists( 'WP_Optimize' ) && is_callable( array( WP_Optimize(), 'get_page_cache' ) ) && defined( 'WPO_CACHE_FILES_DIR' ) ) {
		$caches['WP-Optimize'] = static function () {
			WP_Optimize()->get_page_cache()->purge();
		};
	}
	if ( has_action( 'cache_enabler_clear_site_cache' ) ) {
		$caches['Cache Enabler'] = static function () {
			do_action( 'cache_enabler_clear_site_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Cache Enabler's own hook.
		};
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		$caches['Speed Optimizer (SiteGround)'] = static function () {
			sg_cachepress_purge_cache();
		};
	}
	if ( has_action( 'breeze_clear_all_cache' ) ) {
		$caches['Breeze'] = static function () {
			do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Breeze's own hook.
		};
	}
	if ( has_action( 'wphb_clear_page_cache' ) ) {
		$caches['Hummingbird'] = static function () {
			do_action( 'wphb_clear_page_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hummingbird's own hook.
		};
	}
	if ( has_action( 'rt_nginx_helper_purge_all' ) ) {
		$caches['Nginx Helper'] = static function () {
			do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Nginx Helper's own hook.
		};
	}
	if ( has_action( 'lynbro_purge_page_cache' ) ) {
		$caches['Lynbro Cache'] = static function () {
			do_action( 'lynbro_purge_page_cache', 'lynbro-cookie-consent' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- shared Lynbro hook.
		};
	}
	// Last: the CDN must not fetch a page the cache behind it still holds.
	if ( isset( $GLOBALS['cloudflareHooks'] ) && is_object( $GLOBALS['cloudflareHooks'] ) && is_callable( array( $GLOBALS['cloudflareHooks'], 'purgeCacheEverything' ) ) ) {
		$caches['Cloudflare'] = array( $GLOBALS['cloudflareHooks'], 'purgeCacheEverything' );
	}

	/**
	 * Page caches to clear when the banner changes.
	 *
	 * Add an entry for a cache of your own, or return an empty array to leave
	 * every page cache alone.
	 *
	 * @param array<string,callable> $caches Name => function that clears it.
	 */
	return (array) apply_filters( 'lynbro_cookie_consent_page_caches', $caches );
}

/**
 * Clear the page cache of the current site.
 *
 * @return string[] Names of the caches that were asked to clear.
 */
function lynbro_cookie_consent_clear_page_cache() {
	$GLOBALS['lynbro_cookie_consent_cache_cleared'][ get_current_blog_id() ] = true;

	$done = array();
	foreach ( lynbro_cookie_consent_page_caches() as $name => $clear ) {
		if ( ! is_callable( $clear ) ) {
			continue;
		}
		try {
			call_user_func( $clear );
			$done[] = (string) $name;
		} catch ( \Throwable $e ) {
			// A fault in a cache plugin must not break saving the settings; the
			// settings screen still says when visitors get an old page.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Lynbro Cookie Consent: ' . $name . ': ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug mode only.
			}
		}
	}
	return $done;
}

/**
 * The settings or the banner texts were saved.
 *
 * @return void
 */
function lynbro_cookie_consent_page_cache_on_change() {
	lynbro_cookie_consent_clear_page_cache();
}
foreach ( array( LYNBRO_COOKIE_CONSENT_OPTION, LYNBRO_COOKIE_CONSENT_LANG_OPTION ) as $lynbro_cookie_consent_opt ) {
	add_action( 'add_option_' . $lynbro_cookie_consent_opt, 'lynbro_cookie_consent_page_cache_on_change', 20, 0 );
	add_action( 'update_option_' . $lynbro_cookie_consent_opt, 'lynbro_cookie_consent_page_cache_on_change', 20, 0 );
	add_action( 'delete_option_' . $lynbro_cookie_consent_opt, 'lynbro_cookie_consent_page_cache_on_change', 20, 0 );
}
unset( $lynbro_cookie_consent_opt );

/**
 * Network settings changed: clear every affected site that was not cleared already.
 *
 * @param int[] $sites Site ids.
 * @return void
 */
function lynbro_cookie_consent_page_cache_on_network( $sites ) {
	foreach ( array_map( 'intval', (array) $sites ) as $id ) {
		if ( ! empty( $GLOBALS['lynbro_cookie_consent_cache_cleared'][ $id ] ) ) {
			continue;
		}
		switch_to_blog( $id );
		lynbro_cookie_consent_clear_page_cache();
		restore_current_blog();
	}
}
add_action( 'lynbro_cookie_consent_network_applied', 'lynbro_cookie_consent_page_cache_on_network' );

/**
 * Once after the update to 0.7.9: clear what earlier versions left in the cache.
 *
 * @return void
 */
function lynbro_cookie_consent_page_cache_heal() {
	if ( get_option( 'lynbro_cookie_consent_cache_healed' ) ) {
		return;
	}
	// add_option() is true for one request only, so parallel requests clear once.
	if ( add_option( 'lynbro_cookie_consent_cache_healed', LYNBRO_COOKIE_CONSENT_VERSION ) ) {
		lynbro_cookie_consent_clear_page_cache();
	}
}
add_action( 'wp_loaded', 'lynbro_cookie_consent_page_cache_heal' );

/**
 * "Clear the page cache" button on the settings screen.
 *
 * @return void
 */
function lynbro_cookie_consent_page_cache_clear_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'lynbro-cookie-consent' ) );
	}
	check_admin_referer( 'lynbro_cookie_consent_clear_cache' );
	lynbro_cookie_consent_clear_page_cache();
	wp_safe_redirect( admin_url( 'admin.php?page=lynbro-cookie-consent' ) );
	exit;
}
add_action( 'admin_post_lynbro_cookie_consent_clear_cache', 'lynbro_cookie_consent_page_cache_clear_action' );

/**
 * The warning, hidden until admin.js finds an older banner on the home page.
 *
 * @return void
 */
function lynbro_cookie_consent_page_cache_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$caches = array_keys( lynbro_cookie_consent_page_caches() );
	?>
	<div id="lynbro-cc-stale" class="notice notice-warning inline" role="status" hidden
		data-url="<?php echo esc_url( home_url( '/' ) ); ?>" data-rev="<?php echo esc_attr( lynbro_cookie_consent_settings_rev() ); ?>">
		<p><strong><?php echo esc_html__( 'Visitors still see the old banner.', 'lynbro-cookie-consent' ); ?></strong>
			<?php echo esc_html__( 'A cache keeps an older copy of your home page. While you are signed in you get fresh pages, so you do not notice it.', 'lynbro-cookie-consent' ); ?></p>
		<p><?php echo esc_html__( 'Clear the cache in your cache plugin, your hosting panel or your CDN (for example Cloudflare), then reload this page.', 'lynbro-cookie-consent' ); ?></p>
		<?php if ( $caches ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lynbro_cookie_consent_clear_cache" />
				<?php wp_nonce_field( 'lynbro_cookie_consent_clear_cache' ); ?>
				<p><button type="submit" class="button button-secondary">
					<?php
					/* translators: %s: names of cache plugins, e.g. WP Rocket, Cloudflare. */
					echo esc_html( sprintf( __( 'Clear the page cache (%s)', 'lynbro-cookie-consent' ), implode( ', ', $caches ) ) );
					?>
				</button></p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'lynbro_cookie_consent_page_notices', 'lynbro_cookie_consent_page_cache_notice', 20 );
