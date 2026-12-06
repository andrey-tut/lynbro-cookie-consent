<?php
/**
 * Network settings (multisite): defaults for every site, overrides per site,
 * and applying a value to many sites with a before/after preview.
 *
 * One site option, `lynbro_cookie_consent_network`:
 *   defaults => partial settings for every site of the network,
 *   sites    => [ blog_id => partial settings for that one site ].
 *
 * A site's effective settings, weakest first:
 *   plugin defaults  <  network defaults  <  the site's own saved settings  <  network override for the site.
 * The site screen saves only what differs from the network value, so a later
 * network change still reaches every site that did not choose otherwise.
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LYNBRO_COOKIE_CONSENT_NETWORK_OPTION' ) ) {
	define( 'LYNBRO_COOKIE_CONSENT_NETWORK_OPTION', 'lynbro_cookie_consent_network' );
}

/**
 * The stored network settings.
 *
 * @return array{defaults:array<string,mixed>,sites:array<int,array<string,mixed>>}
 */
function lynbro_cookie_consent_network_get() {
	$raw = is_multisite() ? get_site_option( LYNBRO_COOKIE_CONSENT_NETWORK_OPTION, array() ) : array();
	$raw = is_array( $raw ) ? $raw : array();
	return array(
		'defaults' => isset( $raw['defaults'] ) && is_array( $raw['defaults'] ) ? $raw['defaults'] : array(),
		'sites'    => isset( $raw['sites'] ) && is_array( $raw['sites'] ) ? $raw['sites'] : array(),
	);
}

/**
 * Store the network settings.
 *
 * @param array $network defaults + sites.
 * @return void
 */
function lynbro_cookie_consent_network_put( $network ) {
	$sites = array();
	foreach ( (array) ( $network['sites'] ?? array() ) as $id => $partial ) {
		if ( (int) $id > 0 && is_array( $partial ) && $partial ) {
			$sites[ (int) $id ] = $partial;
		}
	}
	update_site_option(
		LYNBRO_COOKIE_CONSENT_NETWORK_OPTION,
		array(
			'defaults' => (array) ( $network['defaults'] ?? array() ),
			'sites'    => $sites,
		)
	);
}

/**
 * Settings that only make sense on one site and are never set network-wide.
 *
 * @return string[]
 */
function lynbro_cookie_consent_network_site_only_keys() {
	return array( 'exclude_ids', 'declaration_page', 'declaration_aliases' );
}

/**
 * The keys the network may set.
 *
 * @return string[]
 */
function lynbro_cookie_consent_network_keys() {
	remove_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );
	$keys = array_keys( lynbro_cookie_consent_default_options() );
	add_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );
	return array_values( array_diff( $keys, lynbro_cookie_consent_network_site_only_keys() ) );
}

/**
 * Compose effective settings from the four layers.
 *
 * Pure: no WordPress calls, so it can be tested and used for previews.
 *
 * @param array $plugin_defaults Plugin defaults.
 * @param array $net_defaults    Network defaults (partial).
 * @param array $stored          The site's own saved settings (partial or full).
 * @param array $override        Network override for the site (partial).
 * @return array
 */
function lynbro_cookie_consent_compose( $plugin_defaults, $net_defaults, $stored, $override ) {
	$base = array_merge( (array) $plugin_defaults, (array) $net_defaults );
	$out  = array_merge( $base, (array) $stored );
	return array_merge( $out, (array) $override );
}

/**
 * The keys whose value differs between two settings arrays, as before/after.
 *
 * @param array $before Settings.
 * @param array $after  Settings.
 * @return array<string,array{0:mixed,1:mixed}>
 */
function lynbro_cookie_consent_diff( $before, $after ) {
	$out  = array();
	$keys = array_unique( array_merge( array_keys( (array) $before ), array_keys( (array) $after ) ) );
	sort( $keys );
	foreach ( $keys as $key ) {
		$a = $before[ $key ] ?? null;
		$b = $after[ $key ] ?? null;
		if ( wp_json_encode( $a ) !== wp_json_encode( $b ) ) {
			$out[ $key ] = array( $a, $b );
		}
	}
	return $out;
}

/**
 * Sanitize a partial settings array: only the given keys, each cleaned exactly
 * as the settings screen cleans it.
 *
 * @param array $partial Raw partial settings.
 * @return array Clean partial settings (unknown keys dropped).
 */
function lynbro_cookie_consent_clean_partial( $partial ) {
	$partial = (array) $partial;
	$allowed = array_merge( lynbro_cookie_consent_network_keys(), lynbro_cookie_consent_network_site_only_keys() );
	$partial = array_intersect_key( $partial, array_flip( $allowed ) );
	if ( ! $partial ) {
		return array();
	}
	// The sanitizer cleans a whole settings array; give it the defaults plus the
	// new values, and keep only the keys that were asked for.
	$full  = array_merge( lynbro_cookie_consent_default_options(), $partial );
	$clean = lynbro_cookie_consent_sanitize_options( $full );
	return array_intersect_key( $clean, $partial );
}

/**
 * Network defaults as part of the plugin defaults (every site inherits them).
 *
 * @param array $defaults Plugin defaults.
 * @return array
 */
function lynbro_cookie_consent_network_defaults_filter( $defaults ) {
	if ( ! is_multisite() ) {
		return $defaults;
	}
	$net = lynbro_cookie_consent_network_get();
	return array_merge( (array) $defaults, array_diff_key( $net['defaults'], array_flip( lynbro_cookie_consent_network_site_only_keys() ) ) );
}
add_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );

/**
 * The network override for the current site wins over the site's own settings.
 *
 * @param array $options Effective settings so far.
 * @return array
 */
function lynbro_cookie_consent_network_site_override_filter( $options ) {
	if ( ! is_multisite() ) {
		return $options;
	}
	$net = lynbro_cookie_consent_network_get();
	$id  = get_current_blog_id();
	if ( ! empty( $net['sites'][ $id ] ) ) {
		$options = array_merge( $options, (array) $net['sites'][ $id ] );
	}
	return $options;
}
add_filter( 'lynbro_cookie_consent_options', 'lynbro_cookie_consent_network_site_override_filter', 5 );

/**
 * On a network, the site screen stores only what differs from the network's
 * value, so the site keeps inheriting everything else.
 *
 * @param mixed $value New value.
 * @return mixed
 */
function lynbro_cookie_consent_network_strip_inherited( $value ) {
	if ( ! is_multisite() || ! is_array( $value ) ) {
		return $value;
	}
	$net = lynbro_cookie_consent_network_get();
	if ( ! $net['defaults'] ) {
		return $value; // Nothing set network-wide: keep the old behaviour (full array).
	}
	$inherited = lynbro_cookie_consent_default_options(); // Includes the network defaults.
	foreach ( $value as $key => $v ) {
		if ( array_key_exists( $key, $inherited ) && wp_json_encode( $v ) === wp_json_encode( $inherited[ $key ] ) ) {
			unset( $value[ $key ] );
		}
	}
	return $value;
}
add_filter( 'pre_update_option_' . LYNBRO_COOKIE_CONSENT_OPTION, 'lynbro_cookie_consent_network_strip_inherited', 20 );

/**
 * Keys where a site's own saved value differs from the network default, and so
 * wins over it (pure). Usually a full settings array saved before the network had
 * defaults: the site then never follows a network change of that key until
 * `wp lynbro-cookie network reset <key> --site=<id>` removes its own value.
 *
 * @param array $own          The site's own saved settings.
 * @param array $net_defaults Network defaults (partial).
 * @return array<string,mixed> key => the site's own value.
 */
function lynbro_cookie_consent_network_shadowed( $own, $net_defaults ) {
	$out = array();
	foreach ( (array) $net_defaults as $key => $value ) {
		if ( is_array( $own ) && array_key_exists( $key, $own ) && wp_json_encode( $own[ $key ] ) !== wp_json_encode( $value ) ) {
			$out[ $key ] = $own[ $key ];
		}
	}
	return $out;
}

/**
 * Effective settings of one site, computed in that site.
 *
 * @param int $blog_id Site.
 * @return array
 */
function lynbro_cookie_consent_site_effective( $blog_id ) {
	$switched = is_multisite() && (int) $blog_id !== get_current_blog_id();
	if ( $switched ) {
		switch_to_blog( (int) $blog_id );
	}
	$options = lynbro_cookie_consent_get_options();
	if ( $switched ) {
		restore_current_blog();
	}
	return $options;
}

/**
 * Plan a change on many sites: what each site's settings would be after it,
 * without saving anything.
 *
 * Operations:
 *   set-default    $values become network defaults (sites that chose otherwise keep their value);
 *   set-site       $values become the override of each site in $sites;
 *   replace-site   $values become the whole override of each site in $sites (keys left out follow the network);
 *   unset-site     $keys are removed from each site's override;
 *   reset-site     $keys are removed from each site's own saved settings and override
 *                  (the site then follows the network default).
 *
 * @param string $op      Operation.
 * @param array  $values  key => value (set-*), or a list of keys (unset/reset).
 * @param int[]  $sites   Site IDs (empty = every site).
 * @return array{changes:array<int,array<string,array{0:mixed,1:mixed}>>,network:array,stored:array<int,array>}
 */
function lynbro_cookie_consent_network_plan( $op, $values, $sites = array() ) {
	$net    = lynbro_cookie_consent_network_get();
	$after  = $net;
	$stored = array();
	$values  = (array) $values;
	$is_list = array_keys( $values ) === range( 0, count( $values ) - 1 );
	$keys    = $is_list ? array_map( 'sanitize_key', $values ) : array_keys( $values );
	$clean   = $is_list ? array() : lynbro_cookie_consent_clean_partial( $values );

	$all_sites = array_map( 'intval', get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) );
	$sites     = $sites ? array_values( array_intersect( $all_sites, array_map( 'intval', (array) $sites ) ) ) : $all_sites;

	if ( 'set-default' === $op ) {
		$after['defaults'] = array_merge( $after['defaults'], array_diff_key( $clean, array_flip( lynbro_cookie_consent_network_site_only_keys() ) ) );
	}

	remove_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );
	$plugin_defaults = lynbro_cookie_consent_default_options();
	add_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );

	$changes  = array();
	$shadowed = array();
	foreach ( $sites as $id ) {
		$own       = get_blog_option( $id, LYNBRO_COOKIE_CONSENT_OPTION, array() );
		$own       = is_array( $own ) ? $own : array();
		$own_after = $own;
		$ovr       = $after['sites'][ $id ] ?? array();

		if ( 'set-site' === $op ) {
			$ovr = array_merge( $ovr, $clean );
		} elseif ( 'replace-site' === $op ) {
			$ovr = $clean;
		} elseif ( 'unset-site' === $op ) {
			$ovr = array_diff_key( $ovr, array_flip( $keys ) );
		} elseif ( 'reset-site' === $op ) {
			$ovr = array_diff_key( $ovr, array_flip( $keys ) );
			$own_after = array_diff_key( $own, array_flip( $keys ) );
			if ( $own_after !== $own ) {
				$stored[ $id ] = $own_after;
			}
		}
		$after['sites'][ $id ] = $ovr;
		$shadow                = array_diff_key( lynbro_cookie_consent_network_shadowed( $own_after, $after['defaults'] ), $ovr );
		if ( $shadow ) {
			$shadowed[ $id ] = $shadow; // The site's own value wins over the network default for these keys.
		}

		$before_eff = lynbro_cookie_consent_compose( $plugin_defaults, $net['defaults'], $own, $net['sites'][ $id ] ?? array() );
		$after_eff  = lynbro_cookie_consent_compose( $plugin_defaults, $after['defaults'], $own_after, $ovr );
		$diff = lynbro_cookie_consent_diff( $before_eff, $after_eff );
		if ( $diff ) {
			$changes[ $id ] = $diff;
		}
	}

	return array(
		'changes'  => $changes,
		'network'  => $after,
		'stored'   => $stored,
		'shadowed' => $shadowed,
	);
}

/**
 * Carry out a plan made by lynbro_cookie_consent_network_plan().
 *
 * @param array $plan Plan.
 * @return void
 */
function lynbro_cookie_consent_network_apply( $plan ) {
	lynbro_cookie_consent_network_put( $plan['network'] );
	foreach ( (array) $plan['stored'] as $id => $value ) {
		remove_filter( 'pre_update_option_' . LYNBRO_COOKIE_CONSENT_OPTION, 'lynbro_cookie_consent_network_strip_inherited', 20 );
		update_blog_option( (int) $id, LYNBRO_COOKIE_CONSENT_OPTION, $value );
		add_filter( 'pre_update_option_' . LYNBRO_COOKIE_CONSENT_OPTION, 'lynbro_cookie_consent_network_strip_inherited', 20 );
	}
	/**
	 * Network cookie settings changed (purge page caches of the affected sites).
	 *
	 * @param int[] $sites Sites whose effective settings changed.
	 */
	do_action( 'lynbro_cookie_consent_network_applied', array_keys( (array) $plan['changes'] ) );
}
