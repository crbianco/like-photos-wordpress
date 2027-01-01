<?php
/**
 * Plugin Name:       Like Photos – Client Proofing Galleries
 * Description:       Show your like.photos client galleries on your own site and see which photos each client picked. Photos stay on like.photos.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Like Photos
 * Author URI:        https://like.photos/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       like-photos
 * Domain Path:       /languages
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LKPH_VERSION', '0.1.0' );
define( 'LKPH_FILE', __FILE__ );
define( 'LKPH_DIR', plugin_dir_path( __FILE__ ) );
define( 'LKPH_URL', plugin_dir_url( __FILE__ ) );

/**
 * The only like.photos endpoint the plugin talks to. See docs/API.md.
 */
define( 'LKPH_API_URL', 'https://like.photos/functions/wpApi' );

define( 'LKPH_CONNECT_URL', 'https://like.photos/wordpress-connect?utm_source=wordpress' );
define( 'LKPH_OFFER_URL', 'https://like.photos/Subscription?utm_source=wordpress' );
define( 'LKPH_SITE_URL', 'https://like.photos/?utm_source=wordpress' );
define( 'LKPH_TERMS_URL', 'https://like.photos/Terms' );
define( 'LKPH_PRIVACY_URL', 'https://like.photos/Privacy' );

/**
 * Launch offer notice for FREE accounts. Off until it is switched on on purpose.
 * To preview it, add this line to wp-config.php: define( 'LKPH_SHOW_OFFER', true );
 */
if ( ! defined( 'LKPH_SHOW_OFFER' ) ) {
	define( 'LKPH_SHOW_OFFER', false );
}

require_once LKPH_DIR . 'includes/api.php';
require_once LKPH_DIR . 'includes/data.php';
require_once LKPH_DIR . 'includes/visibility.php';
require_once LKPH_DIR . 'includes/frontend.php';
require_once LKPH_DIR . 'includes/blocks.php';

if ( is_admin() ) {
	require_once LKPH_DIR . 'includes/admin.php';
	require_once LKPH_DIR . 'includes/admin-settings.php';
	require_once LKPH_DIR . 'includes/admin-galleries.php';
}

/**
 * Loads the translations that ship with the plugin.
 *
 * WordPress loads language packs from wordpress.org on its own, but the bundled
 * Ukrainian translation in /languages needs this call on WordPress older than 6.8.
 *
 * @return void
 */
function lkph_load_textdomain() {
	// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Needed for the bundled translation on WordPress 6.0 to 6.7.
	load_plugin_textdomain( 'like-photos', false, dirname( plugin_basename( LKPH_FILE ) ) . '/languages' );
}
add_action( 'init', 'lkph_load_textdomain', 1 );

/**
 * The capability needed to connect the account and to see galleries and results.
 *
 * @return string
 */
function lkph_capability() {
	/**
	 * Filters the capability needed to manage the plugin.
	 *
	 * @param string $capability Capability name. Default 'manage_options'.
	 */
	$capability = apply_filters( 'lkph_capability', 'manage_options' );

	return is_string( $capability ) && '' !== $capability ? $capability : 'manage_options';
}
