<?php
/**
 * Network admin → Settings → Cookie Consent.
 *
 * Defaults for every site, an override per site, and every change previewed as
 * "before → after" per site before it is saved.
 *
 * @package LynbroCookieConsent
 */

defined( 'ABSPATH' ) || exit;

/**
 * The settings offered on the network screen, with their input type.
 *
 * @return array<string,array{0:string,1:string,2?:array<string,string>}> key => [type, label, choices].
 */
function lynbro_cookie_consent_network_fields() {
	return array(
		'categories_mode' => array( 'select', __( 'Categories', 'lynbro-cookie-consent' ), array( 'manual' => __( 'The ones set on the site', 'lynbro-cookie-consent' ), 'auto' => __( 'Only what the site really uses (no banner when nothing needs consent)', 'lynbro-cookie-consent' ) ) ),
		'text_preset'     => array( 'select', __( 'Texts', 'lynbro-cookie-consent' ), array( 'lean' => __( 'Short texts that name only what the site uses', 'lynbro-cookie-consent' ), 'classic' => __( 'General texts (earlier versions)', 'lynbro-cookie-consent' ) ) ),
		'consent_mode'    => array( 'select', __( 'Consent mode', 'lynbro-cookie-consent' ), array( 'geo' => 'geo', 'opt-in' => 'opt-in', 'opt-out' => 'opt-out', 'notice' => 'notice' ) ),
		'position'        => array( 'select', __( 'Position', 'lynbro-cookie-consent' ), array( 'bottom-bar' => __( 'Bottom bar', 'lynbro-cookie-consent' ), 'box' => __( 'Box in a corner', 'lynbro-cookie-consent' ), 'center-modal' => __( 'Centered dialog', 'lynbro-cookie-consent' ), 'top' => __( 'Top bar', 'lynbro-cookie-consent' ) ) ),
		'box_corner'      => array( 'select', __( 'Box corner', 'lynbro-cookie-consent' ), array( 'bottom-right' => __( 'Bottom right', 'lynbro-cookie-consent' ), 'bottom-left' => __( 'Bottom left', 'lynbro-cookie-consent' ), 'top-right' => __( 'Top right', 'lynbro-cookie-consent' ), 'top-left' => __( 'Top left', 'lynbro-cookie-consent' ) ) ),
		'box_from'        => array( 'number', __( 'Box only from screen width (px, 0 = always)', 'lynbro-cookie-consent' ) ),
		'theme'           => array( 'select', __( 'Colour scheme', 'lynbro-cookie-consent' ), array( 'site' => __( 'Like the site (theme colours)', 'lynbro-cookie-consent' ), 'light' => __( 'Light', 'lynbro-cookie-consent' ), 'dark' => __( 'Dark', 'lynbro-cookie-consent' ), 'auto' => __( 'Light or dark, as the visitor\'s device', 'lynbro-cookie-consent' ) ) ),
		'font'            => array( 'select', __( 'Font', 'lynbro-cookie-consent' ), array( 'inherit' => __( 'As the page', 'lynbro-cookie-consent' ), 'theme-body' => __( 'Theme body font', 'lynbro-cookie-consent' ), 'theme-heading' => __( 'Theme heading font', 'lynbro-cookie-consent' ), 'system' => __( 'System font', 'lynbro-cookie-consent' ) ) ),
		'font_heading'    => array( 'select', __( 'Title font', 'lynbro-cookie-consent' ), array( 'inherit' => __( 'As the text', 'lynbro-cookie-consent' ), 'theme-heading' => __( 'Theme heading font', 'lynbro-cookie-consent' ), 'theme-body' => __( 'Theme body font', 'lynbro-cookie-consent' ), 'system' => __( 'System font', 'lynbro-cookie-consent' ) ) ),
		'edge'            => array( 'select', __( 'Edge', 'lynbro-cookie-consent' ), array( 'shadow' => __( 'Shadow', 'lynbro-cookie-consent' ), 'line' => __( 'Line in the button colour', 'lynbro-cookie-consent' ), 'none' => __( 'None', 'lynbro-cookie-consent' ) ) ),
		'edge_width'      => array( 'number', __( 'Line width (px)', 'lynbro-cookie-consent' ) ),
		'color_bg'        => array( 'color', __( 'Background', 'lynbro-cookie-consent' ) ),
		'color_text'      => array( 'color', __( 'Text', 'lynbro-cookie-consent' ) ),
		'color_accept'    => array( 'color', __( 'Allow button', 'lynbro-cookie-consent' ) ),
		'color_reject'    => array( 'color', __( 'Decline button (keep it like Allow)', 'lynbro-cookie-consent' ) ),
		'color_btn_text'  => array( 'color', __( 'Button text', 'lynbro-cookie-consent' ) ),
		'color_bg_dark'   => array( 'color', __( 'Background (dark)', 'lynbro-cookie-consent' ) ),
		'color_text_dark' => array( 'color', __( 'Text (dark)', 'lynbro-cookie-consent' ) ),
		'color_accept_dark' => array( 'color', __( 'Allow button (dark)', 'lynbro-cookie-consent' ) ),
		'color_reject_dark' => array( 'color', __( 'Decline button (dark)', 'lynbro-cookie-consent' ) ),
		'color_btn_text_dark' => array( 'color', __( 'Button text (dark)', 'lynbro-cookie-consent' ) ),
		'banner_radius'   => array( 'number', __( 'Banner corner radius (px, 0 = default)', 'lynbro-cookie-consent' ) ),
		'button_radius'   => array( 'number', __( 'Button corner radius (px, -1 = as the banner/theme)', 'lynbro-cookie-consent' ) ),
		'banner_max_width' => array( 'number', __( 'Box/dialog width (px, 0 = default)', 'lynbro-cookie-consent' ) ),
		'mobile_compact'  => array( 'checkbox', __( 'Compact on phones (about a fifth of the screen)', 'lynbro-cookie-consent' ) ),
		'float_button'    => array( 'checkbox', __( 'Floating cookie button', 'lynbro-cookie-consent' ) ),
	);
}

/**
 * Add the screen.
 *
 * @return void
 */
function lynbro_cookie_consent_network_menu() {
	add_submenu_page(
		'settings.php',
		__( 'Cookie Consent', 'lynbro-cookie-consent' ),
		__( 'Cookie Consent', 'lynbro-cookie-consent' ),
		'manage_network_options',
		'lynbro-cookie-network',
		'lynbro_cookie_consent_network_render'
	);
}
add_action( 'network_admin_menu', 'lynbro_cookie_consent_network_menu' );

/**
 * Values from a submitted field set (only fields that are not "follow").
 *
 * @param array $post      Raw $_POST['lcc'].
 * @param bool  $with_skip Respect the per-field "follow the network" boxes.
 * @return array<string,mixed>
 */
function lynbro_cookie_consent_network_read_fields( $post, $with_skip ) {
	$out = array();
	foreach ( lynbro_cookie_consent_network_fields() as $key => $field ) {
		if ( $with_skip && empty( $post['use'][ $key ] ) ) {
			continue;
		}
		if ( 'checkbox' === $field[0] ) {
			$out[ $key ] = empty( $post['v'][ $key ] ) ? 0 : 1;
		} elseif ( isset( $post['v'][ $key ] ) ) {
			$out[ $key ] = sanitize_text_field( wp_unslash( (string) $post['v'][ $key ] ) );
		}
	}
	return $out;
}

/**
 * Handle the forms: preview (store the plan), apply (save it), detect.
 *
 * @return void
 */
function lynbro_cookie_consent_network_handle() {
	if ( ! current_user_can( 'manage_network_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lynbro-cookie-consent' ) );
	}
	check_admin_referer( 'lynbro_cc_network' );
	$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
	$base = network_admin_url( 'settings.php?page=lynbro-cookie-network' );
	$key  = 'lynbro_cc_network_plan_' . get_current_user_id();
	$post = isset( $_POST['lcc'] ) && is_array( $_POST['lcc'] ) ? wp_unslash( $_POST['lcc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned in lynbro_cookie_consent_network_read_fields() and the options sanitizer.

	if ( 'detect' === $step ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $id ) {
			switch_to_blog( (int) $id );
			lynbro_cookie_consent_detect_scan();
			restore_current_blog();
		}
		wp_safe_redirect( add_query_arg( array( 'tab' => 'sites', 'done' => 'detect' ), $base ) );
		exit;
	}

	if ( 'apply' === $step ) {
		$plan = get_site_transient( $key );
		delete_site_transient( $key );
		if ( is_array( $plan ) ) {
			lynbro_cookie_consent_network_apply( $plan );
		}
		wp_safe_redirect( add_query_arg( array( 'done' => 'applied', 'n' => is_array( $plan ) ? count( $plan['changes'] ) : 0 ), $base ) );
		exit;
	}

	$site = isset( $_POST['site'] ) ? absint( $_POST['site'] ) : 0;
	if ( $site ) {
		$plan = lynbro_cookie_consent_network_plan( 'replace-site', lynbro_cookie_consent_network_read_fields( $post, true ), array( $site ) );
	} else {
		$plan = lynbro_cookie_consent_network_plan( 'set-default', lynbro_cookie_consent_network_read_fields( $post, false ) );
		if ( ! empty( $post['reset'] ) ) {
			// Also make every site follow these values (drop their own saved values for them).
			$reset  = lynbro_cookie_consent_network_plan( 'reset-site', array_keys( lynbro_cookie_consent_network_fields() ) );
			$merged = $plan;
			foreach ( $reset['stored'] as $id => $stored ) {
				$merged['stored'][ $id ] = $stored;
			}
			// Recompute the per-site diff with both steps.
			$plan = lynbro_cookie_consent_network_plan_combined( $plan, $merged );
		}
	}
	set_site_transient( $key, $plan, HOUR_IN_SECONDS );
	wp_safe_redirect( add_query_arg( array( 'tab' => 'preview' ), $base ) );
	exit;
}
add_action( 'admin_post_lynbro_cc_network', 'lynbro_cookie_consent_network_handle' );

/**
 * A set-default plan plus "every site follows": recompute what changes per site.
 *
 * @param array $plan   set-default plan.
 * @param array $merged The same with the site settings to rewrite.
 * @return array
 */
function lynbro_cookie_consent_network_plan_combined( $plan, $merged ) {
	$net = lynbro_cookie_consent_network_get();
	remove_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );
	$plugin_defaults = lynbro_cookie_consent_default_options();
	add_filter( 'lynbro_cookie_consent_default_options', 'lynbro_cookie_consent_network_defaults_filter', 20 );
	$changes = array();
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $id ) {
		$id     = (int) $id;
		$own    = get_blog_option( $id, LYNBRO_COOKIE_CONSENT_OPTION, array() );
		$own    = is_array( $own ) ? $own : array();
		$before = lynbro_cookie_consent_compose( $plugin_defaults, $net['defaults'], $own, $net['sites'][ $id ] ?? array() );
		$after  = lynbro_cookie_consent_compose( $plugin_defaults, $merged['network']['defaults'], $merged['stored'][ $id ] ?? $own, $merged['network']['sites'][ $id ] ?? array() );
		$diff   = lynbro_cookie_consent_diff( $before, $after );
		if ( $diff ) {
			$changes[ $id ] = $diff;
		}
	}
	$merged['changes'] = $changes;
	return $merged;
}

/**
 * One form field.
 *
 * @param string $key    Setting.
 * @param array  $field  [type, label, choices].
 * @param mixed  $value  Current value.
 * @param bool   $follow Show a "set here" box (site override form).
 * @param bool   $used   The box is ticked.
 * @return void
 */
function lynbro_cookie_consent_network_field( $key, $field, $value, $follow, $used ) {
	$id = 'lcc-' . $key;
	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field[1] ) . '</label></th><td>';
	if ( $follow ) {
		echo '<label style="margin-right:1em"><input type="checkbox" name="lcc[use][' . esc_attr( $key ) . ']" value="1"' . checked( $used, true, false ) . '> ' . esc_html__( 'Set for this site', 'lynbro-cookie-consent' ) . '</label>';
	}
	if ( 'select' === $field[0] ) {
		echo '<select id="' . esc_attr( $id ) . '" name="lcc[v][' . esc_attr( $key ) . ']">';
		foreach ( $field[2] as $v => $label ) {
			echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $value, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	} elseif ( 'color' === $field[0] ) {
		echo '<input type="color" id="' . esc_attr( $id ) . '" name="lcc[v][' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value ) . '">';
		echo ' <code>' . esc_html( (string) $value ) . '</code>';
	} elseif ( 'number' === $field[0] ) {
		echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="lcc[v][' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value ) . '" min="-1" max="2000">';
	} else {
		echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="lcc[v][' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $value ), true, false ) . '>';
	}
	echo '</td></tr>';
}

/**
 * The screen.
 *
 * @return void
 */
function lynbro_cookie_consent_network_render() {
	if ( ! current_user_can( 'manage_network_options' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only navigation (tab, site, notices).
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'defaults';
	$site = isset( $_GET['site'] ) ? absint( $_GET['site'] ) : 0;
	$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$base = network_admin_url( 'settings.php?page=lynbro-cookie-network' );
	$net  = lynbro_cookie_consent_network_get();

	echo '<div class="wrap"><h1>' . esc_html__( 'Cookie Consent — network', 'lynbro-cookie-consent' ) . '</h1>';
	if ( 'applied' === $done ) {
		/* translators: %d: number of sites */
		echo '<div class="notice notice-success"><p>' . esc_html( sprintf( _n( 'Saved. %d site changed.', 'Saved. %d sites changed.', $n, 'lynbro-cookie-consent' ), $n ) ) . '</p></div>';
	} elseif ( 'detect' === $done ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Every site was checked again.', 'lynbro-cookie-consent' ) . '</p></div>';
	}
	echo '<nav class="nav-tab-wrapper">';
	foreach ( array( 'defaults' => __( 'Defaults for every site', 'lynbro-cookie-consent' ), 'sites' => __( 'Sites', 'lynbro-cookie-consent' ) ) as $t => $label ) {
		echo '<a class="nav-tab' . ( $t === $tab || ( 'site' === $tab && 'sites' === $t ) ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'tab', $t, $base ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';

	if ( 'preview' === $tab ) {
		lynbro_cookie_consent_network_render_preview();
	} elseif ( 'sites' === $tab ) {
		lynbro_cookie_consent_network_render_sites( $net, $base );
	} elseif ( 'site' === $tab && $site ) {
		lynbro_cookie_consent_network_render_site( $net, $site );
	} else {
		lynbro_cookie_consent_network_render_defaults();
	}
	echo '</div>';
}

/**
 * Defaults form.
 *
 * @return void
 */
function lynbro_cookie_consent_network_render_defaults() {
	$eff = lynbro_cookie_consent_default_options(); // Plugin defaults + network defaults.
	echo '<p>' . esc_html__( 'Every site uses these values unless it has its own. Saving shows what changes on each site first.', 'lynbro-cookie-consent' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'lynbro_cc_network' );
	echo '<input type="hidden" name="action" value="lynbro_cc_network"><input type="hidden" name="step" value="preview">';
	echo '<table class="form-table" role="presentation">';
	foreach ( lynbro_cookie_consent_network_fields() as $key => $field ) {
		lynbro_cookie_consent_network_field( $key, $field, $eff[ $key ] ?? '', false, false );
	}
	echo '</table>';
	echo '<p><label><input type="checkbox" name="lcc[reset]" value="1"> ' . esc_html__( 'Also make every site use these values (drops what sites set for them on their own screen)', 'lynbro-cookie-consent' ) . '</label></p>';
	submit_button( __( 'Show what changes', 'lynbro-cookie-consent' ) );
	echo '</form>';
}

/**
 * Sites table.
 *
 * @param array  $net  Network settings.
 * @param string $base Screen URL.
 * @return void
 */
function lynbro_cookie_consent_network_render_sites( $net, $base ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:1em 0">';
	wp_nonce_field( 'lynbro_cc_network' );
	echo '<input type="hidden" name="action" value="lynbro_cc_network"><input type="hidden" name="step" value="detect">';
	submit_button( __( 'Check every site again (chat, video and maps, tags)', 'lynbro-cookie-consent' ), 'secondary', 'submit', false );
	echo '</form>';
	echo '<table class="widefat striped"><thead><tr>';
	foreach ( array( __( 'Site', 'lynbro-cookie-consent' ), __( 'Banner', 'lynbro-cookie-consent' ), __( 'Categories', 'lynbro-cookie-consent' ), __( 'Found', 'lynbro-cookie-consent' ), __( 'Set for this site', 'lynbro-cookie-consent' ), '' ) as $h ) {
		echo '<th scope="col">' . esc_html( $h ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( get_sites( array( 'number' => 0 ) ) as $s ) {
		$id = (int) $s->blog_id;
		switch_to_blog( $id );
		$o     = lynbro_cookie_consent_get_options();
		$found = array();
		foreach ( lynbro_cookie_consent_current_purposes() as $purpose => $services ) {
			$found[] = $purpose . ': ' . implode( ', ', $services );
		}
		$banner = lynbro_cookie_consent_banner_needed();
		restore_current_blog();
		echo '<tr><td>' . esc_html( $s->domain . rtrim( $s->path, '/' ) ) . '</td>';
		echo '<td>' . esc_html( $banner ? __( 'yes', 'lynbro-cookie-consent' ) : __( 'no', 'lynbro-cookie-consent' ) ) . '</td>';
		echo '<td>' . esc_html( implode( ', ', (array) $o['categories'] ) ) . ' <small>(' . esc_html( $o['categories_mode'] ) . ')</small></td>';
		echo '<td>' . esc_html( $found ? implode( '; ', $found ) : '—' ) . '</td>';
		echo '<td>' . esc_html( implode( ', ', array_keys( (array) ( $net['sites'][ $id ] ?? array() ) ) ) ) . '</td>';
		echo '<td><a href="' . esc_url( add_query_arg( array( 'tab' => 'site', 'site' => $id ), $base ) ) . '">' . esc_html__( 'Edit', 'lynbro-cookie-consent' ) . '</a></td></tr>';
	}
	echo '</tbody></table>';
}

/**
 * One site's override form.
 *
 * @param array $net  Network settings.
 * @param int   $site Site ID.
 * @return void
 */
function lynbro_cookie_consent_network_render_site( $net, $site ) {
	$ovr = (array) ( $net['sites'][ $site ] ?? array() );
	$eff = lynbro_cookie_consent_site_effective( $site );
	/* translators: %s: site address */
	echo '<h2>' . esc_html( sprintf( __( 'Set for %s', 'lynbro-cookie-consent' ), wp_parse_url( get_home_url( $site ), PHP_URL_HOST ) . (string) wp_parse_url( get_home_url( $site ), PHP_URL_PATH ) ) ) . '</h2>';
	echo '<p>' . esc_html__( 'Tick what this site sets itself; the rest follows the network.', 'lynbro-cookie-consent' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'lynbro_cc_network' );
	echo '<input type="hidden" name="action" value="lynbro_cc_network"><input type="hidden" name="step" value="preview"><input type="hidden" name="site" value="' . esc_attr( (string) $site ) . '">';
	echo '<table class="form-table" role="presentation">';
	foreach ( lynbro_cookie_consent_network_fields() as $key => $field ) {
		lynbro_cookie_consent_network_field( $key, $field, $eff[ $key ] ?? '', true, array_key_exists( $key, $ovr ) );
	}
	echo '</table>';
	submit_button( __( 'Show what changes', 'lynbro-cookie-consent' ) );
	echo '</form>';
}

/**
 * The stored plan: before → after per site, and the confirm button.
 *
 * @return void
 */
function lynbro_cookie_consent_network_render_preview() {
	$plan = get_site_transient( 'lynbro_cc_network_plan_' . get_current_user_id() );
	if ( ! is_array( $plan ) ) {
		echo '<p>' . esc_html__( 'Nothing to apply.', 'lynbro-cookie-consent' ) . '</p>';
		return;
	}
	if ( ! $plan['changes'] ) {
		echo '<p>' . esc_html__( 'No site would change.', 'lynbro-cookie-consent' ) . '</p>';
	} else {
		/* translators: %d: number of sites */
		echo '<p>' . esc_html( sprintf( _n( '%d site changes:', '%d sites change:', count( $plan['changes'] ), 'lynbro-cookie-consent' ), count( $plan['changes'] ) ) ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Site', 'lynbro-cookie-consent' ) . '</th><th scope="col">' . esc_html__( 'Setting', 'lynbro-cookie-consent' ) . '</th><th scope="col">' . esc_html__( 'Before', 'lynbro-cookie-consent' ) . '</th><th scope="col">' . esc_html__( 'After', 'lynbro-cookie-consent' ) . '</th></tr></thead><tbody>';
		foreach ( $plan['changes'] as $id => $diff ) {
			foreach ( $diff as $key => $pair ) {
				echo '<tr><td>' . esc_html( (string) wp_parse_url( get_home_url( (int) $id ), PHP_URL_HOST ) ) . '</td><td><code>' . esc_html( $key ) . '</code></td>';
				echo '<td>' . esc_html( is_scalar( $pair[0] ) ? (string) $pair[0] : (string) wp_json_encode( $pair[0] ) ) . '</td>';
				echo '<td>' . esc_html( is_scalar( $pair[1] ) ? (string) $pair[1] : (string) wp_json_encode( $pair[1] ) ) . '</td></tr>';
			}
		}
		echo '</tbody></table>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:1em">';
	wp_nonce_field( 'lynbro_cc_network' );
	echo '<input type="hidden" name="action" value="lynbro_cc_network"><input type="hidden" name="step" value="apply">';
	submit_button( __( 'Apply', 'lynbro-cookie-consent' ), 'primary', 'submit', false );
	echo ' <a class="button" href="' . esc_url( network_admin_url( 'settings.php?page=lynbro-cookie-network' ) ) . '">' . esc_html__( 'Cancel', 'lynbro-cookie-consent' ) . '</a>';
	echo '</form>';
}
