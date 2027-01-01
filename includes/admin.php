<?php
/**
 * Admin: menu, assets, form handlers and notices.
 *
 * Every action here checks the capability and a nonce before it does anything.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remembers the hook suffixes of the plugin screens.
 *
 * @param string|null $add Hook suffix to remember.
 * @return string[]
 */
function lkph_admin_hooks( $add = null ) {
	static $hooks = array();

	if ( is_string( $add ) && '' !== $add ) {
		$hooks[] = $add;
	}

	return $hooks;
}

/**
 * Address of a plugin screen.
 *
 * @param string $page "galleries" or "settings".
 * @param array  $args Extra query arguments.
 * @return string
 */
function lkph_admin_url( $page = 'galleries', $args = array() ) {
	$args = array_merge( array( 'page' => 'settings' === $page ? 'lkph-settings' : 'lkph-galleries' ), $args );

	return add_query_arg( $args, admin_url( 'admin.php' ) );
}

/**
 * Adds the "Like Photos" menu.
 *
 * @return void
 */
function lkph_admin_menu() {
	$capability = lkph_capability();

	lkph_admin_hooks(
		add_menu_page(
			__( 'Like Photos', 'like-photos' ),
			__( 'Like Photos', 'like-photos' ),
			$capability,
			'lkph-galleries',
			'lkph_render_galleries_page',
			'dashicons-format-gallery',
			11
		)
	);

	lkph_admin_hooks(
		add_submenu_page(
			'lkph-galleries',
			__( 'Galleries', 'like-photos' ),
			__( 'Galleries', 'like-photos' ),
			$capability,
			'lkph-galleries',
			'lkph_render_galleries_page'
		)
	);

	lkph_admin_hooks(
		add_submenu_page(
			'lkph-galleries',
			__( 'Like Photos Settings', 'like-photos' ),
			__( 'Settings', 'like-photos' ),
			$capability,
			'lkph-settings',
			'lkph_render_settings_page'
		)
	);
}
add_action( 'admin_menu', 'lkph_admin_menu' );

/**
 * Loads the small admin stylesheet and script on the plugin screens only.
 *
 * @param string $hook_suffix Current admin page.
 * @return void
 */
function lkph_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, lkph_admin_hooks(), true ) ) {
		return;
	}

	wp_enqueue_style( 'lkph-admin', LKPH_URL . 'assets/css/admin.css', array(), LKPH_VERSION );
	wp_enqueue_script( 'lkph-admin', LKPH_URL . 'assets/js/admin.js', array( 'wp-a11y' ), LKPH_VERSION, true );

	// Interface text only. The key is never passed to JavaScript.
	wp_localize_script(
		'lkph-admin',
		'lkphAdmin',
		array(
			'copied'            => __( 'Copied', 'like-photos' ),
			'copyFailed'        => __( 'Could not copy. Select the text and copy it by hand.', 'like-photos' ),
			'verifying'         => __( 'Verifying…', 'like-photos' ),
			'confirmDisconnect' => __( 'Disconnect this site from like.photos? Your galleries will disappear from this site until you connect again. Nothing is deleted on like.photos.', 'like-photos' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'lkph_admin_assets' );

/**
 * Adds a "Settings" link on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function lkph_plugin_action_links( $links ) {
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( lkph_admin_url( 'settings' ) ),
		esc_html__( 'Settings', 'like-photos' )
	);

	array_unshift( $links, $settings );

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( LKPH_FILE ), 'lkph_plugin_action_links' );

/*
 * One-time notices shown after a form was submitted.
 */

/**
 * Saves a notice for the current user. It is shown once on the next plugin screen.
 *
 * @param string $type "success" or "error".
 * @param string $code What happened.
 * @param array  $data Optional error details.
 * @return void
 */
function lkph_set_notice( $type, $code, $data = array() ) {
	set_transient(
		'lkph_notice_' . get_current_user_id(),
		array(
			'type' => 'success' === $type ? 'success' : 'error',
			'code' => (string) $code,
			'data' => is_array( $data ) ? $data : array(),
		),
		MINUTE_IN_SECONDS
	);
}

/**
 * Text of a one-time notice.
 *
 * @param string $code What happened.
 * @param array  $data Optional error details.
 * @return string
 */
function lkph_notice_text( $code, $data = array() ) {
	switch ( $code ) {
		case 'connected':
			return __( 'Connected. Your galleries are ready.', 'like-photos' );

		case 'disconnected':
			return __( 'Disconnected. The key was removed from this site.', 'like-photos' );

		case 'refreshed':
			return __( 'Updated just now.', 'like-photos' );

		case 'visibility_saved':
			return __( 'Saved. The galleries list on your site is up to date.', 'like-photos' );

		case 'visibility_incomplete':
			return __( 'Nothing was saved, because the form did not arrive completely. Please try again. If it happens again, ask your hosting company to raise the PHP limit "max_input_vars".', 'like-photos' );

		case 'key_format':
			return __( 'That does not look like a like.photos key. A key starts with lkp_. Copy the whole key and paste it again.', 'like-photos' );

		case 'key_rejected':
			return __( 'like.photos did not accept this key. Copy the whole key again, or get a new one with the "Get your key" button.', 'like-photos' );
	}

	return lkph_error_text( $code, $data );
}

/**
 * Technical details of an error, for the person who has to fix it. Never holds the key.
 *
 * @param array $data Error details.
 * @return string
 */
function lkph_error_details( $data ) {
	if ( ! is_array( $data ) ) {
		return '';
	}

	if ( ! empty( $data['detail'] ) && is_string( $data['detail'] ) ) {
		return $data['detail'];
	}

	if ( ! empty( $data['status'] ) ) {
		return 'HTTP ' . (int) $data['status'];
	}

	return '';
}

/**
 * Prints a native WordPress notice.
 *
 * @param string $type    "success", "error", "warning" or "info".
 * @param string $message Plain text.
 * @param string $details Optional technical details.
 * @param bool   $inline  True to keep the notice where it is printed.
 * @return void
 */
function lkph_print_notice( $type, $message, $details = '', $inline = false ) {
	$type    = in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info';
	$classes = 'notice notice-' . $type . ( $inline ? ' inline' : ' is-dismissible' );

	echo '<div class="' . esc_attr( $classes ) . '"><p>' . esc_html( $message ) . '</p>';

	if ( '' !== $details ) {
		echo '<p class="description">' . esc_html__( 'Technical details:', 'like-photos' ) . ' <code>' . esc_html( $details ) . '</code></p>';
	}

	echo '</div>';
}

/**
 * Prints the one-time notice, if there is one, and forgets it.
 *
 * @return void
 */
function lkph_render_notices() {
	$transient = 'lkph_notice_' . get_current_user_id();
	$notice    = get_transient( $transient );

	if ( ! is_array( $notice ) || empty( $notice['code'] ) ) {
		return;
	}

	delete_transient( $transient );

	$data = isset( $notice['data'] ) && is_array( $notice['data'] ) ? $notice['data'] : array();
	$type = isset( $notice['type'] ) && 'success' === $notice['type'] ? 'success' : 'error';

	lkph_print_notice(
		$type,
		lkph_notice_text( (string) $notice['code'], $data ),
		'error' === $type ? lkph_error_details( $data ) : ''
	);
}

/**
 * Prints an error from like.photos as an inline notice.
 *
 * @param WP_Error $error  The error.
 * @param string   $suffix Optional extra sentence, for example about the saved copy.
 * @param string   $type   Notice type.
 * @return void
 */
function lkph_render_error( $error, $suffix = '', $type = 'warning' ) {
	$message = $error->get_error_message();

	if ( '' !== $suffix ) {
		$message .= ' ' . $suffix;
	}

	lkph_print_notice( $type, $message, lkph_error_details( $error->get_error_data() ), true );
}

/**
 * "Updated 3 minutes ago".
 *
 * @param int $time When the data was fetched.
 * @return string
 */
function lkph_updated_text( $time ) {
	if ( $time <= 0 ) {
		return '';
	}

	if ( ( time() - $time ) < MINUTE_IN_SECONDS ) {
		return __( 'Updated just now.', 'like-photos' );
	}

	return sprintf(
		/* translators: %s: time span, for example "3 minutes". */
		__( 'Updated %s ago.', 'like-photos' ),
		human_time_diff( $time, time() )
	);
}

/**
 * A date from like.photos in the site's date format.
 *
 * @param int  $timestamp Unix time.
 * @param bool $with_time True to add the time of day.
 * @return string
 */
function lkph_format_date( $timestamp, $with_time = false ) {
	if ( $timestamp <= 0 ) {
		return '';
	}

	$format = (string) get_option( 'date_format', 'F j, Y' );

	if ( $with_time ) {
		$format .= ' ' . (string) get_option( 'time_format', 'H:i' );
	}

	return (string) wp_date( $format, $timestamp );
}

/**
 * Prints a "Refresh" button as its own small form.
 *
 * @param string $target       "account", "galleries" or "results".
 * @param string $gallery_id   Gallery ID, for "results".
 * @param string $button_class CSS classes of the button.
 * @return void
 */
function lkph_render_refresh_form( $target, $gallery_id = '', $button_class = 'button' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lkph-inline-form">
		<input type="hidden" name="action" value="lkph_refresh">
		<input type="hidden" name="lkph_target" value="<?php echo esc_attr( $target ); ?>">
		<?php if ( '' !== $gallery_id ) : ?>
			<input type="hidden" name="lkph_gallery" value="<?php echo esc_attr( $gallery_id ); ?>">
		<?php endif; ?>
		<?php wp_nonce_field( 'lkph_refresh', 'lkph_refresh_nonce' ); ?>
		<button type="submit" class="<?php echo esc_attr( $button_class ); ?>"><?php esc_html_e( 'Refresh', 'like-photos' ); ?></button>
	</form>
	<?php
}

/*
 * Form handlers (admin-post.php).
 */

/**
 * Stops the request unless the current user may manage the plugin.
 *
 * @return void
 */
function lkph_require_capability() {
	if ( ! current_user_can( lkph_capability() ) ) {
		wp_die(
			esc_html__( 'Sorry, you are not allowed to do this.', 'like-photos' ),
			'',
			array( 'response' => 403 )
		);
	}
}

/**
 * "Verify": checks the pasted key with like.photos and saves it only when it works.
 *
 * @return void
 */
function lkph_handle_connect() {
	lkph_require_capability();
	check_admin_referer( 'lkph_connect', 'lkph_connect_nonce' );

	$raw = isset( $_POST['lkph_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['lkph_api_key'] ) ) : '';
	$key = lkph_sanitize_api_key( $raw );

	if ( '' === $key ) {
		lkph_set_notice( 'error', 'key_format' );
		wp_safe_redirect( lkph_admin_url( 'settings' ) );
		exit;
	}

	$account = lkph_fetch_account( $key );

	if ( is_wp_error( $account ) ) {
		if ( 'lkph_invalid_key' === $account->get_error_code() ) {
			lkph_set_notice( 'error', 'key_rejected' );
		} else {
			lkph_set_notice( 'error', $account->get_error_code(), $account->get_error_data() );
		}

		wp_safe_redirect( lkph_admin_url( 'settings' ) );
		exit;
	}

	// Autoload is off: the key is only read when the plugin needs it.
	delete_option( 'lkph_api_key' );
	add_option( 'lkph_api_key', $key, '', false );

	lkph_clear_key_invalid();
	lkph_flush_cache();
	lkph_cache_set( 'account', $account );
	lkph_bind_visibility_to_account( $account );

	lkph_set_notice( 'success', 'connected' );
	wp_safe_redirect( lkph_admin_url( 'settings' ) );
	exit;
}
add_action( 'admin_post_lkph_connect', 'lkph_handle_connect' );

/**
 * "Disconnect": removes the key and everything that was cached with it.
 *
 * @return void
 */
function lkph_handle_disconnect() {
	lkph_require_capability();
	check_admin_referer( 'lkph_disconnect', 'lkph_disconnect_nonce' );

	lkph_flush_cache();
	delete_option( 'lkph_api_key' );
	lkph_clear_key_invalid();

	lkph_set_notice( 'success', 'disconnected' );
	wp_safe_redirect( lkph_admin_url( 'settings' ) );
	exit;
}
add_action( 'admin_post_lkph_disconnect', 'lkph_handle_disconnect' );

/**
 * "Refresh": fetches fresh data and goes back to the screen the button was on.
 *
 * When the refresh fails, the screen itself explains what went wrong.
 *
 * @return void
 */
function lkph_handle_refresh() {
	lkph_require_capability();
	check_admin_referer( 'lkph_refresh', 'lkph_refresh_nonce' );

	$target     = isset( $_POST['lkph_target'] ) ? sanitize_key( wp_unslash( $_POST['lkph_target'] ) ) : '';
	$gallery_id = isset( $_POST['lkph_gallery'] ) ? lkph_clean_id( sanitize_text_field( wp_unslash( $_POST['lkph_gallery'] ) ) ) : '';

	if ( 'account' === $target ) {
		$result   = lkph_get_account( true );
		$redirect = lkph_admin_url( 'settings' );
	} elseif ( 'results' === $target && '' !== $gallery_id ) {
		$result   = lkph_get_results( $gallery_id, true );
		$redirect = lkph_admin_url( 'galleries', array( 'gallery' => $gallery_id ) );
	} else {
		$result   = lkph_get_galleries( true );
		$redirect = lkph_admin_url( 'galleries' );
	}

	if ( null === $result['error'] ) {
		lkph_set_notice( 'success', 'refreshed' );
	}

	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_lkph_refresh', 'lkph_handle_refresh' );

/**
 * "Save changes" on the Galleries screen: which galleries are in the list on the site.
 *
 * @return void
 */
function lkph_handle_save_visibility() {
	lkph_require_capability();
	check_admin_referer( 'lkph_visibility', 'lkph_visibility_nonce' );

	// This is the last field of the form. When it is missing, the server cut the form short.
	if ( empty( $_POST['lkph_form_end'] ) ) {
		lkph_set_notice( 'error', 'visibility_incomplete' );
		wp_safe_redirect( lkph_admin_url( 'galleries' ) );
		exit;
	}

	// Every gallery that was on the screen, and the ones that were ticked.
	$known  = isset( $_POST['lkph_known'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['lkph_known'] ) ) ) : array();
	$ticked = isset( $_POST['lkph_show'] ) && is_array( $_POST['lkph_show'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['lkph_show'] ) ) : array();

	$known  = lkph_clean_id_list( $known );
	$ticked = array_fill_keys( lkph_clean_id_list( $ticked ), true );

	$choices = lkph_get_visibility();
	$show    = array_fill_keys( $choices['show'], true );
	$hide    = array_fill_keys( $choices['hide'], true );

	foreach ( $known as $gallery_id ) {
		if ( isset( $ticked[ $gallery_id ] ) ) {
			$show[ $gallery_id ] = true;
			unset( $hide[ $gallery_id ] );
		} else {
			$hide[ $gallery_id ] = true;
			unset( $show[ $gallery_id ] );
		}
	}

	// Forget galleries that no longer exist, but only when the complete list is at hand.
	$result = lkph_get_galleries();

	if ( null === $result['error'] && is_array( $result['data'] ) && empty( $result['data']['truncated'] ) ) {
		$existing = array();

		foreach ( $result['data']['items'] as $gallery ) {
			$existing[ $gallery['id'] ] = true;
		}

		$show = array_intersect_key( $show, $existing );
		$hide = array_intersect_key( $hide, $existing );
	}

	$choices['auto'] = ! empty( $_POST['lkph_auto'] );
	$choices['show'] = array_map( 'strval', array_keys( $show ) );
	$choices['hide'] = array_map( 'strval', array_keys( $hide ) );

	lkph_save_visibility( $choices );

	lkph_set_notice( 'success', 'visibility_saved' );
	wp_safe_redirect( lkph_admin_url( 'galleries' ) );
	exit;
}
add_action( 'admin_post_lkph_save_visibility', 'lkph_handle_save_visibility' );

/*
 * Notices outside the plugin screens.
 */

/**
 * Points to the settings right after activation, and warns when the key stopped working.
 * Shown on the Dashboard and Plugins screens only.
 *
 * @return void
 */
function lkph_admin_notices() {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
		return;
	}

	if ( ! current_user_can( lkph_capability() ) ) {
		return;
	}

	if ( ! lkph_is_connected() ) {
		if ( 'plugins' !== $screen->id ) {
			return;
		}

		$message = __( 'Like Photos is active. Connect your like.photos account to show your galleries on this site.', 'like-photos' );
		$link    = __( 'Connect', 'like-photos' );
		$type    = 'info';
	} elseif ( lkph_is_key_invalid() ) {
		$message = __( 'Like Photos: like.photos no longer accepts the saved key, so your galleries are hidden on this site.', 'like-photos' );
		$link    = __( 'Fix it in Settings', 'like-photos' );
		$type    = 'error';
	} else {
		return;
	}

	printf(
		'<div class="notice notice-%1$s"><p>%2$s <a href="%3$s">%4$s</a></p></div>',
		esc_attr( $type ),
		esc_html( $message ),
		esc_url( lkph_admin_url( 'settings' ) ),
		esc_html( $link )
	);
}
add_action( 'admin_notices', 'lkph_admin_notices' );

/**
 * Suggests a paragraph for the site's privacy policy (Settings > Privacy).
 *
 * @return void
 */
function lkph_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}

	$content  = '<p>' . esc_html__( 'This site shows client photo galleries that are hosted by like.photos. Gallery cover images are loaded from like.photos, so like.photos receives the IP address and browser details of visitors who open a page with galleries. When a visitor opens a gallery, it opens on like.photos.', 'like-photos' ) . '</p>';
	$content .= '<p>' . sprintf(
		/* translators: %s: link to the like.photos privacy policy. */
		esc_html__( 'The like.photos privacy policy: %s', 'like-photos' ),
		'<a href="' . esc_url( LKPH_PRIVACY_URL ) . '">' . esc_html( LKPH_PRIVACY_URL ) . '</a>'
	) . '</p>';

	wp_add_privacy_policy_content( 'Like Photos', wp_kses_post( $content ) );
}
add_action( 'admin_init', 'lkph_privacy_policy_content' );
