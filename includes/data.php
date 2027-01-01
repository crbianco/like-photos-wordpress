<?php
/**
 * Cached access to the account, the galleries and the results.
 *
 * Nothing here talks to like.photos directly. It calls lkph_api_request() and keeps
 * the answers in transients, so pages stay fast and the API is not called on every view.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How long a cached answer counts as fresh.
 *
 * @return int Seconds.
 */
function lkph_cache_ttl() {
	/**
	 * Filters how long answers from like.photos are cached.
	 *
	 * @param int $seconds Cache lifetime in seconds. Default five minutes.
	 */
	$seconds = (int) apply_filters( 'lkph_cache_ttl', 5 * MINUTE_IN_SECONDS );

	return max( MINUTE_IN_SECONDS, min( HOUR_IN_SECONDS, $seconds ) );
}

/**
 * How long the last good answer is kept as a fallback for when like.photos cannot be reached.
 *
 * @return int Seconds.
 */
function lkph_stale_ttl() {
	return 12 * HOUR_IN_SECONDS;
}

/**
 * A random string that is part of every cache name. Changing it drops the whole cache.
 *
 * @return string
 */
function lkph_cache_salt() {
	$salt = get_option( 'lkph_cache_salt', '' );

	if ( ! is_string( $salt ) || '' === $salt ) {
		$salt = wp_generate_password( 12, false );
		update_option( 'lkph_cache_salt', $salt, false );
	}

	return $salt;
}

/**
 * Transient name for a piece of cached data.
 *
 * @param string $name What is cached, for example "galleries".
 * @return string
 */
function lkph_cache_key( $name ) {
	return 'lkph_' . md5( lkph_cache_salt() . '|' . $name );
}

/**
 * Stores data in the cache.
 *
 * @param string $name What is cached.
 * @param mixed  $data The data.
 * @return void
 */
function lkph_cache_set( $name, $data ) {
	set_transient(
		lkph_cache_key( $name ),
		array(
			't' => time(),
			'd' => $data,
		),
		lkph_stale_ttl()
	);
}

/**
 * Drops everything the plugin has cached.
 *
 * @return void
 */
function lkph_flush_cache() {
	foreach ( array( 'account', 'galleries', 'cooldown' ) as $name ) {
		delete_transient( lkph_cache_key( $name ) );
	}

	// Cached results of single galleries become unreachable and expire on their own.
	update_option( 'lkph_cache_salt', wp_generate_password( 12, false ), false );
}

/**
 * Whether like.photos has rejected the saved key.
 *
 * @return bool
 */
function lkph_is_key_invalid() {
	return (bool) get_option( 'lkph_key_invalid', 0 );
}

/**
 * Remembers that the saved key stopped working, so the API is left alone until a
 * key is verified again.
 *
 * @return void
 */
function lkph_mark_key_invalid() {
	update_option( 'lkph_key_invalid', time(), false );
	lkph_flush_cache();
}

/**
 * Forgets that the key was rejected.
 *
 * @return void
 */
function lkph_clear_key_invalid() {
	delete_option( 'lkph_key_invalid' );
}

/**
 * Pauses API calls after a failure, so a slow or failing API does not slow down every page.
 *
 * @param WP_Error $error The failure.
 * @return void
 */
function lkph_set_cooldown( $error ) {
	$data     = $error->get_error_data();
	$data     = is_array( $data ) ? $data : array();
	$retry_at = isset( $data['retry_at'] ) ? (int) $data['retry_at'] : 0;
	$seconds  = $retry_at > time() ? $retry_at - time() : MINUTE_IN_SECONDS;
	$seconds  = max( 10, min( $seconds, 15 * MINUTE_IN_SECONDS ) );

	set_transient(
		lkph_cache_key( 'cooldown' ),
		array(
			'code' => $error->get_error_code(),
			'data' => $data,
		),
		$seconds
	);
}

/**
 * Returns cached data, refreshing it from like.photos when it is older than the cache lifetime.
 *
 * When a refresh fails, the last good copy is returned together with the error.
 *
 * @param string   $name    What is cached.
 * @param callable $fetcher Function that returns fresh data or a WP_Error.
 * @param bool     $force   True to skip the cache (the "Refresh" button).
 * @return array {
 *     @type mixed         $data  The data, or null when there is none.
 *     @type WP_Error|null $error The problem, or null when everything went well.
 *     @type int           $time  When the data was fetched (Unix time), 0 when there is none.
 * }
 */
function lkph_cached( $name, $fetcher, $force = false ) {
	$result = array(
		'data'  => null,
		'error' => null,
		'time'  => 0,
	);

	if ( ! lkph_is_connected() ) {
		$result['error'] = lkph_error( 'lkph_not_connected' );
		return $result;
	}

	$key_was_invalid = lkph_is_key_invalid();

	if ( $key_was_invalid && ! $force ) {
		$result['error'] = lkph_error( 'lkph_invalid_key' );
		return $result;
	}

	$cache_key = lkph_cache_key( $name );
	$entry     = get_transient( $cache_key );

	if ( is_array( $entry ) && isset( $entry['t'] ) && array_key_exists( 'd', $entry ) ) {
		$result['data'] = $entry['d'];
		$result['time'] = (int) $entry['t'];
	}

	if ( ! $force ) {
		if ( $result['time'] > 0 && ( time() - $result['time'] ) < lkph_cache_ttl() ) {
			return $result;
		}

		$cooldown = get_transient( lkph_cache_key( 'cooldown' ) );

		if ( is_array( $cooldown ) && ! empty( $cooldown['code'] ) ) {
			$result['error'] = lkph_error( (string) $cooldown['code'], isset( $cooldown['data'] ) ? $cooldown['data'] : array() );
			return $result;
		}
	}

	$fresh = call_user_func( $fetcher );

	if ( is_wp_error( $fresh ) ) {
		$result['error'] = $fresh;

		switch ( $fresh->get_error_code() ) {
			case 'lkph_invalid_key':
				// Never keep showing data for a key that no longer works.
				lkph_mark_key_invalid();
				$result['data'] = null;
				$result['time'] = 0;
				break;

			case 'lkph_not_found':
				delete_transient( $cache_key );
				$result['data'] = null;
				$result['time'] = 0;
				break;

			default:
				lkph_set_cooldown( $fresh );
		}

		return $result;
	}

	lkph_cache_set( $name, $fresh );
	delete_transient( lkph_cache_key( 'cooldown' ) );

	if ( $key_was_invalid ) {
		lkph_clear_key_invalid();
	}

	$result['data']  = $fresh;
	$result['error'] = null;
	$result['time']  = time();

	return $result;
}

/*
 * Cleaning up what comes back from the API. Everything is still escaped on output.
 */

/**
 * One line of plain text. Keeps the characters as they are (file names must stay exact).
 *
 * @param mixed $value Raw value.
 * @param int   $max   Maximum length.
 * @return string
 */
function lkph_clean_line( $value, $max = 500 ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$text = wp_check_invalid_utf8( (string) $value );
	$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $text ) );

	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
}

/**
 * Plain text that may have line breaks (a client's message).
 *
 * @param mixed $value Raw value.
 * @param int   $max   Maximum length.
 * @return string
 */
function lkph_clean_text( $value, $max = 5000 ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$text = wp_check_invalid_utf8( (string) $value );
	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$text = trim( (string) preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]+/', ' ', $text ) );

	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
}

/**
 * A gallery ID. Returns an empty string for anything that does not look like one.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function lkph_clean_id( $value ) {
	if ( ! is_scalar( $value ) || is_bool( $value ) ) {
		return '';
	}

	$id = trim( (string) $value );

	return preg_match( '/^[A-Za-z0-9_.:\-]{1,128}$/', $id ) ? $id : '';
}

/**
 * A count. Never negative.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function lkph_clean_count( $value ) {
	return is_numeric( $value ) ? max( 0, (int) $value ) : 0;
}

/**
 * A plan limit. Null means unlimited.
 *
 * @param mixed $value Raw value.
 * @return int|null
 */
function lkph_clean_limit( $value ) {
	return is_numeric( $value ) ? max( 0, (int) $value ) : null;
}

/**
 * A web address. Only http and https are allowed.
 *
 * @param mixed $value Raw value.
 * @return string Empty string when there is no usable address.
 */
function lkph_clean_url( $value ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return '';
	}

	return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
}

/**
 * A date from the API as a Unix timestamp.
 *
 * @param mixed $value Raw value (ISO 8601 text, or a timestamp in seconds or milliseconds).
 * @return int 0 when there is no date.
 */
function lkph_clean_time( $value ) {
	if ( is_int( $value ) || is_float( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) {
		$timestamp = (float) $value;

		if ( $timestamp > 100000000000 ) {
			$timestamp = $timestamp / 1000;
		}

		return $timestamp > 0 ? (int) $timestamp : 0;
	}

	if ( is_string( $value ) && '' !== trim( $value ) ) {
		$timestamp = strtotime( $value );

		return $timestamp ? (int) $timestamp : 0;
	}

	return 0;
}

/**
 * Account data in a fixed shape.
 *
 * @param array $raw The "account" object from the API.
 * @return array
 */
function lkph_normalize_account( $raw ) {
	$raw = is_array( $raw ) ? $raw : array();

	return array(
		'email'           => lkph_clean_line( isset( $raw['email'] ) ? $raw['email'] : '', 254 ),
		'plan'            => strtoupper( lkph_clean_line( isset( $raw['plan'] ) ? $raw['plan'] : '', 40 ) ),
		'photos_used'     => lkph_clean_count( isset( $raw['photos_used'] ) ? $raw['photos_used'] : 0 ),
		'photos_limit'    => lkph_clean_limit( isset( $raw['photos_limit'] ) ? $raw['photos_limit'] : null ),
		'galleries_used'  => lkph_clean_count( isset( $raw['galleries_used'] ) ? $raw['galleries_used'] : 0 ),
		'galleries_limit' => lkph_clean_limit( isset( $raw['galleries_limit'] ) ? $raw['galleries_limit'] : null ),
	);
}

/**
 * One gallery in a fixed shape.
 *
 * @param mixed $raw One item of the "galleries" list from the API.
 * @return array|null Null when the item has no usable ID.
 */
function lkph_normalize_gallery( $raw ) {
	if ( ! is_array( $raw ) ) {
		return null;
	}

	$id = lkph_clean_id( isset( $raw['id'] ) ? $raw['id'] : '' );

	if ( '' === $id ) {
		return null;
	}

	return array(
		'id'               => $id,
		'name'             => lkph_clean_line( isset( $raw['name'] ) ? $raw['name'] : '', 300 ),
		'status'           => lkph_clean_line( isset( $raw['status'] ) ? $raw['status'] : '', 40 ),
		'photo_count'      => lkph_clean_count( isset( $raw['photo_count'] ) ? $raw['photo_count'] : 0 ),
		'selected_count'   => lkph_clean_count( isset( $raw['selected_count'] ) ? $raw['selected_count'] : 0 ),
		'clients_total'    => lkph_clean_count( isset( $raw['clients_total'] ) ? $raw['clients_total'] : 0 ),
		'clients_finished' => lkph_clean_count( isset( $raw['clients_finished'] ) ? $raw['clients_finished'] : 0 ),
		'cover_url'        => lkph_clean_url( isset( $raw['cover_url'] ) ? $raw['cover_url'] : '' ),
		'url'              => lkph_clean_url( isset( $raw['url'] ) ? $raw['url'] : '' ),
		'created_at'       => lkph_clean_time( isset( $raw['created_at'] ) ? $raw['created_at'] : 0 ),
		'expires_at'       => lkph_clean_time( isset( $raw['expires_at'] ) ? $raw['expires_at'] : 0 ),
	);
}

/**
 * The results of one gallery in a fixed shape.
 *
 * @param array $raw The decoded "results" response.
 * @return array
 */
function lkph_normalize_results( $raw ) {
	$gallery = isset( $raw['gallery'] ) && is_array( $raw['gallery'] ) ? $raw['gallery'] : array();
	$clients = array();

	if ( isset( $raw['clients'] ) && is_array( $raw['clients'] ) ) {
		foreach ( $raw['clients'] as $client ) {
			if ( ! is_array( $client ) ) {
				continue;
			}

			$filenames = array();

			if ( isset( $client['filenames'] ) && is_array( $client['filenames'] ) ) {
				foreach ( $client['filenames'] as $filename ) {
					$filename = lkph_clean_line( $filename, 255 );

					if ( '' !== $filename ) {
						$filenames[] = $filename;
					}
				}
			}

			$clients[] = array(
				'email'          => lkph_clean_line( isset( $client['email'] ) ? $client['email'] : '', 254 ),
				'finished'       => ! empty( $client['finished'] ),
				'finished_at'    => lkph_clean_time( isset( $client['finished_at'] ) ? $client['finished_at'] : 0 ),
				'selected_count' => lkph_clean_count( isset( $client['selected_count'] ) ? $client['selected_count'] : 0 ),
				'message'        => lkph_clean_text( isset( $client['message'] ) ? $client['message'] : '' ),
				'filenames'      => $filenames,
			);
		}
	}

	return array(
		'gallery' => array(
			'id'          => lkph_clean_id( isset( $gallery['id'] ) ? $gallery['id'] : '' ),
			'name'        => lkph_clean_line( isset( $gallery['name'] ) ? $gallery['name'] : '', 300 ),
			'photo_count' => lkph_clean_count( isset( $gallery['photo_count'] ) ? $gallery['photo_count'] : 0 ),
			'url'         => lkph_clean_url( isset( $gallery['url'] ) ? $gallery['url'] : '' ),
		),
		'clients' => $clients,
	);
}

/*
 * Fetching.
 */

/**
 * Asks like.photos about the account.
 *
 * @param string|null $key Key to use. Null means the saved key.
 * @return array|WP_Error
 */
function lkph_fetch_account( $key = null ) {
	$response = lkph_api_request( 'account', array(), $key );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	if ( empty( $response['account'] ) || ! is_array( $response['account'] ) ) {
		return lkph_error( 'lkph_bad_response' );
	}

	return lkph_normalize_account( $response['account'] );
}

/**
 * How many pages of galleries (50 each) are fetched at most.
 *
 * @return int
 */
function lkph_max_gallery_pages() {
	/**
	 * Filters how many pages of galleries are fetched. One page holds 50 galleries.
	 *
	 * @param int $pages Number of pages. Default 10.
	 */
	$pages = (int) apply_filters( 'lkph_max_gallery_pages', 10 );

	return max( 1, min( 40, $pages ) );
}

/**
 * Asks like.photos for the active galleries, following the cursor page by page.
 *
 * @return array|WP_Error {
 *     @type array $items     Galleries, newest first.
 *     @type bool  $truncated True when there are more galleries than were fetched.
 * }
 */
function lkph_fetch_galleries() {
	$items     = array();
	$seen      = array();
	$cursor    = '';
	$pages     = 0;
	$max_pages = lkph_max_gallery_pages();
	$started   = time();
	$truncated = false;

	do {
		$response = lkph_api_request( 'galleries', '' === $cursor ? array() : array( 'cursor' => $cursor ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( ! isset( $response['galleries'] ) || ! is_array( $response['galleries'] ) ) {
			return lkph_error( 'lkph_bad_response' );
		}

		foreach ( $response['galleries'] as $raw ) {
			$gallery = lkph_normalize_gallery( $raw );

			if ( null !== $gallery && ! isset( $seen[ $gallery['id'] ] ) ) {
				$seen[ $gallery['id'] ] = true;
				$items[]                = $gallery;
			}
		}

		++$pages;

		$next = '';

		if ( ! empty( $response['has_more'] ) && isset( $response['next_cursor'] ) && is_scalar( $response['next_cursor'] ) ) {
			$next = (string) $response['next_cursor'];
		}

		// Stop on a repeated cursor, on the page limit, or when this is taking too long.
		if ( '' !== $next && ( $next === $cursor || $pages >= $max_pages || ( time() - $started ) > 20 ) ) {
			$truncated = true;
			$next      = '';
		}

		$cursor = $next;
	} while ( '' !== $cursor );

	return array(
		'items'     => $items,
		'truncated' => $truncated,
	);
}

/**
 * Asks like.photos for the results of one gallery.
 *
 * @param string $gallery_id Gallery ID.
 * @return array|WP_Error
 */
function lkph_fetch_results( $gallery_id ) {
	$response = lkph_api_request( 'results', array( 'gallery_id' => $gallery_id ) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	if ( ! isset( $response['gallery'] ) || ! is_array( $response['gallery'] ) ) {
		return lkph_error( 'lkph_bad_response' );
	}

	return lkph_normalize_results( $response );
}

/*
 * What the rest of the plugin calls.
 */

/**
 * The connected account.
 *
 * @param bool $force True to skip the cache.
 * @return array See lkph_cached().
 */
function lkph_get_account( $force = false ) {
	return lkph_cached( 'account', 'lkph_fetch_account', $force );
}

/**
 * The active galleries.
 *
 * @param bool $force True to skip the cache.
 * @return array See lkph_cached(). "data" holds "items" and "truncated".
 */
function lkph_get_galleries( $force = false ) {
	return lkph_cached( 'galleries', 'lkph_fetch_galleries', $force );
}

/**
 * The results of one gallery.
 *
 * @param string $gallery_id Gallery ID.
 * @param bool   $force      True to skip the cache.
 * @return array See lkph_cached(). "data" holds "gallery" and "clients".
 */
function lkph_get_results( $gallery_id, $force = false ) {
	$gallery_id = lkph_clean_id( $gallery_id );

	if ( '' === $gallery_id ) {
		return array(
			'data'  => null,
			'error' => lkph_error( 'lkph_not_found' ),
			'time'  => 0,
		);
	}

	return lkph_cached(
		'results:' . $gallery_id,
		function () use ( $gallery_id ) {
			return lkph_fetch_results( $gallery_id );
		},
		$force
	);
}

/**
 * Galleries that can be shown to visitors: the ones that have a public link.
 *
 * Never returns an error. When something is wrong the list is simply empty.
 *
 * @return array
 */
function lkph_get_public_galleries() {
	$result = lkph_get_galleries();
	$items  = array();

	if ( is_array( $result['data'] ) && isset( $result['data']['items'] ) && is_array( $result['data']['items'] ) ) {
		foreach ( $result['data']['items'] as $gallery ) {
			if ( '' !== $gallery['url'] ) {
				$items[] = $gallery;
			}
		}
	}

	return $items;
}

/**
 * A gallery name that is never empty.
 *
 * @param array $gallery Gallery data.
 * @return string
 */
function lkph_gallery_name( $gallery ) {
	if ( isset( $gallery['name'] ) && '' !== $gallery['name'] ) {
		return $gallery['name'];
	}

	return __( 'Untitled gallery', 'like-photos' );
}
