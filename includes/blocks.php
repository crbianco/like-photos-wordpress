<?php
/**
 * Gutenberg blocks. Both are rendered by PHP with the same functions as the shortcodes,
 * so the block and the shortcode always give the same output.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the editor script and the two blocks.
 *
 * @return void
 */
function lkph_register_blocks() {
	$asset_file = LKPH_DIR . 'build/index.asset.php';

	// The compiled editor script is missing (a source checkout that was never built).
	if ( ! file_exists( $asset_file ) ) {
		return;
	}

	$asset = require $asset_file;

	wp_register_script(
		'lkph-blocks',
		LKPH_URL . 'build/index.js',
		isset( $asset['dependencies'] ) ? $asset['dependencies'] : array(),
		isset( $asset['version'] ) ? $asset['version'] : LKPH_VERSION,
		true
	);

	wp_set_script_translations( 'lkph-blocks', 'like-photos', LKPH_DIR . 'languages' );

	register_block_type(
		LKPH_DIR . 'build/galleries',
		array( 'render_callback' => 'lkph_block_render_galleries' )
	);

	register_block_type(
		LKPH_DIR . 'build/gallery',
		array( 'render_callback' => 'lkph_block_render_gallery' )
	);
}
add_action( 'init', 'lkph_register_blocks' );

/**
 * Wrapper attributes for a block.
 *
 * In the editor preview the editor adds its own wrapper (with alignment and so on),
 * so the preview gets a plain class and nothing is applied twice.
 *
 * @param string $css_class Base CSS class.
 * @return string Escaped HTML attributes.
 */
function lkph_block_wrapper_attributes( $css_class ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return 'class="' . esc_attr( $css_class ) . '"';
	}

	return get_block_wrapper_attributes( array( 'class' => $css_class ) );
}

/**
 * Renders the "Client Galleries" block.
 *
 * @return string
 */
function lkph_block_render_galleries() {
	return lkph_render_galleries( lkph_block_wrapper_attributes( 'lkph-galleries' ) );
}

/**
 * Renders the "Single Gallery" block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function lkph_block_render_gallery( $attributes ) {
	$gallery_id = isset( $attributes['galleryId'] ) && is_string( $attributes['galleryId'] ) ? $attributes['galleryId'] : '';

	return lkph_render_gallery( $gallery_id, lkph_block_wrapper_attributes( 'lkph-single' ) );
}

/**
 * REST route for the gallery picker of the "Single Gallery" block.
 *
 * It returns gallery names and IDs to logged-in editors. It never returns the key.
 *
 * @return void
 */
function lkph_register_rest_routes() {
	register_rest_route(
		'lkph/v1',
		'/galleries',
		array(
			'methods'             => 'GET',
			'callback'            => 'lkph_rest_galleries',
			'permission_callback' => 'lkph_rest_permission',
		)
	);
}
add_action( 'rest_api_init', 'lkph_register_rest_routes' );

/**
 * Only people who can edit content may list galleries in the editor.
 *
 * @return bool
 */
function lkph_rest_permission() {
	return current_user_can( 'edit_posts' );
}

/**
 * Returns the galleries for the picker.
 *
 * @return WP_REST_Response
 */
function lkph_rest_galleries() {
	$connected = lkph_is_connected();
	$galleries = array();
	$message   = '';

	if ( ! $connected ) {
		$message = lkph_error_text( 'lkph_not_connected' );
	} else {
		$result = lkph_get_galleries();

		if ( is_array( $result['data'] ) && isset( $result['data']['items'] ) ) {
			foreach ( $result['data']['items'] as $gallery ) {
				$galleries[] = array(
					'id'     => $gallery['id'],
					'name'   => lkph_gallery_name( $gallery ),
					'hasUrl' => '' !== $gallery['url'],
				);
			}
		} elseif ( $result['error'] instanceof WP_Error ) {
			$message = $result['error']->get_error_message();
		}
	}

	return rest_ensure_response(
		array(
			'connected'   => $connected,
			'galleries'   => $galleries,
			'message'     => $message,
			'settingsUrl' => current_user_can( lkph_capability() ) ? admin_url( 'admin.php?page=lkph-settings' ) : '',
		)
	);
}
