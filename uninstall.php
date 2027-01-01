<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Removes the key, the other options and everything that was cached.
 *
 * @package LikePhotos
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes the plugin's data from the current site.
 *
 * @return void
 */
function lkph_uninstall_site() {
	global $wpdb;

	delete_option( 'lkph_api_key' );
	delete_option( 'lkph_key_invalid' );
	delete_option( 'lkph_cache_salt' );
	delete_option( 'lkph_site_galleries' );

	// Cache names contain a hash, so they are removed by their shared prefix.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall. There is no API to delete transients by prefix.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_lkph_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_lkph_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$lkph_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $lkph_site_ids as $lkph_site_id ) {
		switch_to_blog( (int) $lkph_site_id );
		lkph_uninstall_site();
		restore_current_blog();
	}
} else {
	lkph_uninstall_site();
}
