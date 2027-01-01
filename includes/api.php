<?php
/**
 * The like.photos API client. Every request to like.photos goes through
 * lkph_api_request(). The contract is described in docs/API.md.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the saved key, or an empty string when the site is not connected.
 *
 * @return string
 */
function lkph_get_api_key() {
	$key = get_option( 'lkph_api_key', '' );

	return is_string( $key ) ? $key : '';
}

/**
 * Whether a key is saved on this site.
 *
 * @return bool
 */
function lkph_is_connected() {
	return '' !== lkph_get_api_key();
}

/**
 * Cleans up a pasted key. Returns an empty string when it does not look like a key.
 *
 * @param mixed $raw The pasted value.
 * @return string
 */
function lkph_sanitize_api_key( $raw ) {
	if ( ! is_string( $raw ) ) {
		return '';
	}

	// People often copy a key with a trailing space or a line break.
	$key = preg_replace( '/\s+/', '', $raw );

	// Printable ASCII only, so the key is always safe to send as a header value.
	if ( ! is_string( $key ) || ! preg_match( '/^lkp_[\x21-\x7E]{4,250}$/', $key ) ) {
		return '';
	}

	return $key;
}

/**
 * A short, safe way to show which key is saved. The full key is never printed.
 *
 * @param string $key The key.
 * @return string
 */
function lkph_mask_api_key( $key ) {
	$key = (string) $key;

	if ( strlen( $key ) < 16 ) {
		return 'lkp_••••••••';
	}

	return 'lkp_••••••••' . substr( $key, -4 );
}

/**
 * Request timeout in seconds.
 *
 * @return int
 */
function lkph_timeout() {
	/**
	 * Filters how long the plugin waits for like.photos to answer.
	 *
	 * @param int $seconds Timeout in seconds. Default 10.
	 */
	$seconds = (int) apply_filters( 'lkph_timeout', 10 );

	return max( 3, min( 30, $seconds ) );
}

/**
 * Builds an error with a plain-language message.
 *
 * Codes: lkph_not_connected, lkph_invalid_key, lkph_not_found, lkph_bad_request,
 * lkph_rate_limited, lkph_unavailable, lkph_network, lkph_bad_response.
 *
 * @param string $code Error code.
 * @param array  $data Optional details: 'retry_at' (timestamp), 'detail' (string), 'status' (int).
 * @return WP_Error
 */
function lkph_error( $code, $data = array() ) {
	$data = is_array( $data ) ? $data : array();

	return new WP_Error( $code, lkph_error_text( $code, $data ), $data );
}

/**
 * Plain-language text for an error code.
 *
 * @param string $code Error code.
 * @param array  $data Details that belong to the error.
 * @return string
 */
function lkph_error_text( $code, $data = array() ) {
	switch ( $code ) {
		case 'lkph_not_connected':
			return __( 'This site is not connected to like.photos yet.', 'like-photos' );

		case 'lkph_invalid_key':
			return __( 'like.photos did not accept the key. It may have been replaced or deleted.', 'like-photos' );

		case 'lkph_not_found':
			return __( 'This gallery was not found on like.photos. It may have been deleted or archived.', 'like-photos' );

		case 'lkph_bad_request':
			return __( 'like.photos could not read the request. Update the plugin to the latest version and try again.', 'like-photos' );

		case 'lkph_rate_limited':
			$wait = isset( $data['retry_at'] ) ? (int) $data['retry_at'] - time() : 0;

			if ( $wait > 0 ) {
				return sprintf(
					/* translators: %s: how long to wait, for example "30 seconds" or "2 minutes". */
					__( 'Too many requests in a short time. Please wait %s and try again.', 'like-photos' ),
					lkph_format_wait( $wait )
				);
			}

			return __( 'Too many requests in a short time. Please wait a minute and try again.', 'like-photos' );

		case 'lkph_unavailable':
			return __( 'like.photos is temporarily unavailable. Your galleries are safe. Please try again in a few minutes.', 'like-photos' );

		case 'lkph_network':
			return __( 'Your site could not reach like.photos. Please try again. If this keeps happening, ask your hosting company whether outgoing connections are blocked.', 'like-photos' );

		case 'lkph_bad_response':
		default:
			return __( 'like.photos sent a reply the plugin did not expect. Please try again in a few minutes.', 'like-photos' );
	}
}

/**
 * Turns a number of seconds into "30 seconds" or "2 minutes".
 *
 * @param int $seconds Seconds to wait.
 * @return string
 */
function lkph_format_wait( $seconds ) {
	$seconds = max( 1, (int) $seconds );

	if ( $seconds < MINUTE_IN_SECONDS ) {
		/* translators: %s: number of seconds. */
		return sprintf( _n( '%s second', '%s seconds', $seconds, 'like-photos' ), number_format_i18n( $seconds ) );
	}

	$minutes = (int) ceil( $seconds / MINUTE_IN_SECONDS );

	/* translators: %s: number of minutes. */
	return sprintf( _n( '%s minute', '%s minutes', $minutes, 'like-photos' ), number_format_i18n( $minutes ) );
}

/**
 * Reads a Retry-After header. It can be a number of seconds or an HTTP date.
 *
 * @param mixed $value Header value.
 * @return int Seconds to wait, 0 when unknown.
 */
function lkph_parse_retry_after( $value ) {
	if ( is_array( $value ) ) {
		$value = reset( $value );
	}

	$value = trim( (string) $value );

	if ( '' === $value ) {
		return 0;
	}

	if ( ctype_digit( $value ) ) {
		$seconds = (int) $value;
	} else {
		$timestamp = strtotime( $value );
		$seconds   = $timestamp ? $timestamp - time() : 0;
	}

	return max( 0, min( $seconds, HOUR_IN_SECONDS ) );
}

/**
 * Sends one request to like.photos.
 *
 * The key travels in the X-Api-Key header, from this server only. It is never put in
 * a URL, in the Authorization header, or anywhere a browser could read it.
 *
 * @param string      $action One of: account, galleries, results.
 * @param array       $args   Extra body fields ("cursor" or "gallery_id").
 * @param string|null $key    Key to use. Null means the saved key.
 * @return array|WP_Error Decoded response on success.
 */
function lkph_api_request( $action, $args = array(), $key = null ) {
	if ( null === $key ) {
		$key = lkph_get_api_key();
	}

	if ( ! is_string( $key ) || '' === $key ) {
		return lkph_error( 'lkph_not_connected' );
	}

	$body           = is_array( $args ) ? $args : array();
	$body['action'] = $action;

	$response = wp_remote_post(
		LKPH_API_URL,
		array(
			'timeout'     => lkph_timeout(),
			'redirection' => 0,
			'user-agent'  => 'like-photos-wp/' . LKPH_VERSION,
			'headers'     => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
				'X-Api-Key'    => $key,
			),
			'body'        => wp_json_encode( $body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return lkph_error( 'lkph_network', array( 'detail' => $response->get_error_message() ) );
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );

	if ( ! is_array( $data ) ) {
		$data = array();
	}

	$retry_after = lkph_parse_retry_after( wp_remote_retrieve_header( $response, 'retry-after' ) );
	$details     = array( 'status' => $status );

	if ( $retry_after > 0 ) {
		$details['retry_at'] = time() + $retry_after;
	}

	if ( 401 === $status || ( isset( $data['code'] ) && 'INVALID_KEY' === $data['code'] ) ) {
		return lkph_error( 'lkph_invalid_key', $details );
	}

	if ( 429 === $status ) {
		return lkph_error( 'lkph_rate_limited', $details );
	}

	// A 404 only has a meaning for a single gallery. For anything else it is unexpected.
	if ( 404 === $status ) {
		return lkph_error( 'results' === $action ? 'lkph_not_found' : 'lkph_bad_response', $details );
	}

	if ( 400 === $status ) {
		return lkph_error( 'lkph_bad_request', $details );
	}

	if ( $status >= 500 ) {
		return lkph_error( 'lkph_unavailable', $details );
	}

	if ( $status < 200 || $status >= 300 || ! isset( $data['ok'] ) || true !== $data['ok'] ) {
		return lkph_error( 'lkph_bad_response', $details );
	}

	return $data;
}
