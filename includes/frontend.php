<?php
/**
 * Front end: shortcodes and the card markup that the blocks reuse.
 *
 * Visitors never see an error. When something is wrong they get an empty state,
 * and logged-in editors get a short note that explains why.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the stylesheet and the shortcodes.
 *
 * @return void
 */
function lkph_frontend_init() {
	wp_register_style( 'lkph-frontend', LKPH_URL . 'assets/css/frontend.css', array(), LKPH_VERSION );

	add_shortcode( 'like_photos_galleries', 'lkph_shortcode_galleries' );
	add_shortcode( 'like_photos_gallery', 'lkph_shortcode_gallery' );
}
add_action( 'init', 'lkph_frontend_init', 5 );

/**
 * Loads the stylesheet in the page head when the page uses a gallery shortcode or block.
 * Pages without galleries get no CSS from this plugin.
 *
 * @return void
 */
function lkph_frontend_assets() {
	if ( ! is_singular() ) {
		return;
	}

	$post = get_post();

	if ( ! ( $post instanceof WP_Post ) ) {
		return;
	}

	if (
		has_shortcode( $post->post_content, 'like_photos_galleries' )
		|| has_shortcode( $post->post_content, 'like_photos_gallery' )
		|| has_block( 'like-photos/galleries', $post )
		|| has_block( 'like-photos/gallery', $post )
	) {
		wp_enqueue_style( 'lkph-frontend' );
	}
}
add_action( 'wp_enqueue_scripts', 'lkph_frontend_assets' );

/**
 * Shortcode [like_photos_galleries]: the galleries that are ticked for the site and have a public link.
 *
 * @return string
 */
function lkph_shortcode_galleries() {
	return lkph_render_galleries();
}

/**
 * Shortcode [like_photos_gallery id="..."]: one gallery card.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function lkph_shortcode_gallery( $atts = array() ) {
	$atts = shortcode_atts( array( 'id' => '' ), $atts, 'like_photos_gallery' );

	// The visual editor likes to turn straight quotes into curly ones. Keep only what an ID can hold.
	$gallery_id = (string) preg_replace( '/[^A-Za-z0-9_.:\-]/', '', (string) $atts['id'] );

	return lkph_render_gallery( $gallery_id );
}

/**
 * Whether the current visitor is someone who edits the site and should see helpful notes.
 *
 * @return bool
 */
function lkph_can_see_hints() {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

/**
 * A note for editors. Visitors get an empty string.
 *
 * @param string $message Plain text.
 * @param string $screen  Where the fix is: "settings", "galleries", or empty for no link.
 * @return string
 */
function lkph_hint_html( $message, $screen = 'settings' ) {
	if ( '' === $message || ! lkph_can_see_hints() ) {
		return '';
	}

	$html = '<p class="lkph-hint"><strong>Like Photos:</strong> ' . esc_html( $message );

	if ( '' !== $screen && current_user_can( lkph_capability() ) ) {
		if ( 'galleries' === $screen ) {
			$html .= ' <a href="' . esc_url( admin_url( 'admin.php?page=lkph-galleries' ) ) . '">' . esc_html__( 'Open the Galleries screen', 'like-photos' ) . '</a>.';
		} else {
			$html .= ' <a href="' . esc_url( admin_url( 'admin.php?page=lkph-settings' ) ) . '">' . esc_html__( 'Open the plugin settings', 'like-photos' ) . '</a>.';
		}
	}

	$html .= ' <em>' . esc_html__( 'Only you see this note. Visitors do not.', 'like-photos' ) . '</em></p>';

	return $html;
}

/**
 * Why no galleries can be shown, in plain language. Empty string when all is well.
 *
 * @return string
 */
function lkph_frontend_problem() {
	if ( ! lkph_is_connected() ) {
		return __( 'This site is not connected to like.photos yet, so no galleries are shown.', 'like-photos' );
	}

	$result = lkph_get_galleries();

	// A saved copy is being shown, so there is nothing to explain.
	if ( null !== $result['data'] ) {
		return '';
	}

	if ( $result['error'] instanceof WP_Error ) {
		return $result['error']->get_error_message();
	}

	return '';
}

/**
 * One gallery card: cover and name. Opens the gallery in a new tab.
 *
 * @param array $gallery Gallery data with a non-empty "url".
 * @return string
 */
function lkph_card_html( $gallery ) {
	$html = '<a class="lkph-card" href="' . esc_url( $gallery['url'] ) . '" target="_blank" rel="noopener">';

	$html .= '<span class="lkph-card__cover">';

	if ( '' !== $gallery['cover_url'] ) {
		$html .= '<img src="' . esc_url( $gallery['cover_url'] ) . '" alt="" loading="lazy" decoding="async">';
	}

	$html .= '</span>';
	$html .= '<span class="lkph-card__name">' . esc_html( lkph_gallery_name( $gallery ) ) . '</span>';
	$html .= '<span class="lkph-screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'like-photos' ) . '</span>';
	$html .= '</a>';

	return $html;
}

/**
 * The grid of gallery cards. Used by the shortcode and by the block.
 *
 * @param string $wrapper_attributes Attributes for the wrapper, already escaped. Empty for the default.
 * @return string
 */
function lkph_render_galleries( $wrapper_attributes = '' ) {
	wp_enqueue_style( 'lkph-frontend' );

	$galleries = lkph_get_listed_galleries();
	$html      = '<div ' . ( '' !== $wrapper_attributes ? $wrapper_attributes : 'class="lkph-galleries"' ) . '>';

	if ( empty( $galleries ) ) {
		/**
		 * Filters the text visitors see when there are no galleries to show.
		 * Return an empty string to show nothing.
		 *
		 * @param string $text Empty state text.
		 */
		$empty_text = (string) apply_filters( 'lkph_empty_text', __( 'There are no galleries to show right now.', 'like-photos' ) );

		if ( '' !== $empty_text ) {
			$html .= '<p class="lkph-empty">' . esc_html( $empty_text ) . '</p>';
		}

		$problem = lkph_frontend_problem();
		$screen  = 'settings';

		if ( '' === $problem ) {
			$screen = 'galleries';

			if ( empty( lkph_get_public_galleries() ) ) {
				$problem = __( 'You have no active galleries with a public link yet. Create one on like.photos, then tick it on the Galleries screen.', 'like-photos' );
			} else {
				$problem = __( 'No gallery is ticked for the list on your site yet. Tick the ones to show on the Galleries screen and save.', 'like-photos' );
			}
		}

		$html .= lkph_hint_html( $problem, $screen );
	} else {
		$html .= '<div class="lkph-grid" role="list">';

		foreach ( $galleries as $gallery ) {
			$html .= '<div class="lkph-grid__item" role="listitem">' . lkph_card_html( $gallery ) . '</div>';
		}

		$html .= '</div>';
	}

	$html .= '</div>';

	return $html;
}

/**
 * One gallery card. Used by the shortcode and by the block.
 *
 * Placing a single gallery is a decision of its own, so it does not depend on
 * what is ticked for the galleries list.
 * Visitors get nothing when the gallery cannot be shown. Editors get a note.
 *
 * @param string $gallery_id         Gallery ID.
 * @param string $wrapper_attributes Attributes for the wrapper, already escaped. Empty for the default.
 * @return string
 */
function lkph_render_gallery( $gallery_id, $wrapper_attributes = '' ) {
	$gallery_id = lkph_clean_id( $gallery_id );
	$found      = null;

	if ( '' !== $gallery_id ) {
		foreach ( lkph_get_public_galleries() as $gallery ) {
			if ( $gallery['id'] === $gallery_id ) {
				$found = $gallery;
				break;
			}
		}
	}

	$attributes = '' !== $wrapper_attributes ? $wrapper_attributes : 'class="lkph-single"';

	if ( null !== $found ) {
		wp_enqueue_style( 'lkph-frontend' );

		return '<div ' . $attributes . '>' . lkph_card_html( $found ) . '</div>';
	}

	$screen = 'galleries';

	if ( '' === $gallery_id ) {
		$problem = __( 'No gallery is chosen here yet. Choose a gallery in the block, or copy a ready shortcode on the Galleries screen.', 'like-photos' );
	} else {
		$problem = lkph_frontend_problem();

		if ( '' === $problem ) {
			$problem = __( 'This gallery cannot be shown. It may be archived or expired, or it has no public link yet.', 'like-photos' );
		} else {
			$screen = 'settings';
		}
	}

	$hint = lkph_hint_html( $problem, $screen );

	if ( '' === $hint ) {
		return '';
	}

	wp_enqueue_style( 'lkph-frontend' );

	return '<div ' . $attributes . '>' . $hint . '</div>';
}
