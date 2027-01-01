<?php
/**
 * Admin: the list of galleries and the results of one gallery.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Router for the "Galleries" screen.
 *
 * @return void
 */
function lkph_render_galleries_page() {
	if ( ! current_user_can( lkph_capability() ) ) {
		return;
	}

	if ( ! lkph_is_connected() ) {
		lkph_render_not_connected_page();
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view. The value only selects which gallery to show.
	if ( isset( $_GET['gallery'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view. The value only selects which gallery to show.
		lkph_render_results_view( lkph_clean_id( sanitize_text_field( wp_unslash( $_GET['gallery'] ) ) ) );
		return;
	}

	lkph_render_galleries_list();
}

/**
 * Shown on the "Galleries" screen before the site is connected.
 *
 * @return void
 */
function lkph_render_not_connected_page() {
	?>
	<div class="wrap lkph-wrap">
		<h1><?php esc_html_e( 'Galleries', 'like-photos' ); ?></h1>
		<?php lkph_render_notices(); ?>
		<div class="card lkph-card">
			<h2 class="title"><?php esc_html_e( 'Connect your like.photos account first', 'like-photos' ); ?></h2>
			<p><?php esc_html_e( 'Your galleries will appear here as soon as this site is connected. It takes about a minute.', 'like-photos' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( lkph_admin_url( 'settings' ) ); ?>"><?php esc_html_e( 'Connect', 'like-photos' ); ?></a></p>
		</div>
	</div>
	<?php
}

/**
 * Prints what went wrong while loading data, in plain language.
 *
 * @param array $result Result of lkph_cached().
 * @return void
 */
function lkph_render_result_error( $result ) {
	if ( ! ( $result['error'] instanceof WP_Error ) ) {
		return;
	}

	if ( 'lkph_invalid_key' === $result['error']->get_error_code() ) {
		echo '<div class="notice notice-error inline"><p>';
		esc_html_e( 'like.photos no longer accepts the saved key, so your galleries are hidden on this site.', 'like-photos' );
		echo ' <a href="' . esc_url( lkph_admin_url( 'settings' ) ) . '">' . esc_html__( 'Fix it in Settings', 'like-photos' ) . '</a></p></div>';
		return;
	}

	$suffix = '';

	if ( null !== $result['data'] && $result['time'] > 0 ) {
		$suffix = sprintf(
			/* translators: %s: time span, for example "12 minutes". */
			__( 'Showing the copy saved %s ago.', 'like-photos' ),
			human_time_diff( $result['time'], time() )
		);
	}

	lkph_render_error( $result['error'], $suffix );
}

/**
 * The shortcode that shows one gallery.
 *
 * @param string $gallery_id Gallery ID.
 * @return string
 */
function lkph_single_shortcode( $gallery_id ) {
	return '[like_photos_gallery id="' . $gallery_id . '"]';
}

/**
 * The list of galleries, with the choice of which ones appear on the site.
 *
 * @return void
 */
function lkph_render_galleries_list() {
	$result    = lkph_get_galleries();
	$items     = is_array( $result['data'] ) && isset( $result['data']['items'] ) ? $result['data']['items'] : array();
	$truncated = is_array( $result['data'] ) && ! empty( $result['data']['truncated'] );
	$choices   = lkph_get_visibility();
	$ids       = array();
	$on_site   = 0;

	foreach ( $items as $gallery ) {
		$ids[] = $gallery['id'];

		if ( '' !== $gallery['url'] && lkph_is_gallery_listed( $gallery['id'], $choices ) ) {
			++$on_site;
		}
	}
	?>
	<div class="wrap lkph-wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Galleries', 'like-photos' ); ?></h1>
		<?php lkph_render_refresh_form( 'galleries', '', 'page-title-action' ); ?>
		<hr class="wp-header-end">
		<?php
		lkph_render_notices();
		lkph_render_result_error( $result );
		?>

		<?php if ( empty( $items ) && null === $result['error'] ) : ?>
			<div class="card lkph-card">
				<h2 class="title"><?php esc_html_e( 'No active galleries yet', 'like-photos' ); ?></h2>
				<p><?php esc_html_e( 'Create a gallery and upload photos on like.photos. Then come back here and press "Refresh".', 'like-photos' ); ?></p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( LKPH_SITE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open like.photos', 'like-photos' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'like-photos' ); ?></span></a>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $items ) ) : ?>
			<p class="description">
				<?php
				echo esc_html( lkph_updated_text( $result['time'] ) );
				echo ' ';
				esc_html_e( 'Galleries are created and filled with photos on like.photos. Here you see the progress and the results.', 'like-photos' );

				if ( $truncated ) {
					echo ' ';
					printf(
						/* translators: %s: number of galleries. */
						esc_html__( 'Only the newest %s galleries are shown.', 'like-photos' ),
						esc_html( number_format_i18n( count( $items ) ) )
					);
				}
				?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="lkph-visibility-form">
				<input type="hidden" name="action" value="lkph_save_visibility">
				<?php wp_nonce_field( 'lkph_visibility', 'lkph_visibility_nonce' ); ?>
				<input type="hidden" name="lkph_known" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">

				<div class="lkph-visibility">
					<h2><?php esc_html_e( 'Galleries list on your site', 'like-photos' ); ?></h2>
					<p>
						<?php esc_html_e( 'The "Like Photos: Client Galleries" block and the [like_photos_galleries] shortcode show only the galleries you tick in the "On your site" column. A gallery you place on a page by itself is always shown.', 'like-photos' ); ?>
					</p>
					<p>
						<strong>
							<?php
							printf(
								/* translators: 1: number of galleries in the list on the site, 2: number of all galleries. */
								esc_html__( 'On your site now: %1$s of %2$s.', 'like-photos' ),
								esc_html( number_format_i18n( $on_site ) ),
								esc_html( number_format_i18n( count( $items ) ) )
							);
							?>
						</strong>
					</p>
					<p>
						<label for="lkph-auto">
							<input type="checkbox" id="lkph-auto" name="lkph_auto" value="1" <?php checked( $choices['auto'] ); ?>>
							<?php esc_html_e( 'Show new galleries on my site automatically', 'like-photos' ); ?>
						</label>
						<br>
						<span class="description"><?php esc_html_e( 'Leave this off if some of your shoots are private. A new gallery then stays off your site until you tick it.', 'like-photos' ); ?></span>
					</p>
				</div>

				<div class="lkph-save-bar">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'like-photos' ); ?></button>
					<span class="hide-if-no-js">
						<button type="button" class="button-link" data-lkph-tick="all"><?php esc_html_e( 'Tick all', 'like-photos' ); ?></button>
						|
						<button type="button" class="button-link" data-lkph-tick="none"><?php esc_html_e( 'Untick all', 'like-photos' ); ?></button>
					</span>
					<span class="lkph-unsaved" role="status" hidden><?php esc_html_e( 'You have changes that are not saved yet.', 'like-photos' ); ?></span>
				</div>

				<table class="wp-list-table widefat fixed striped table-view-list lkph-table">
					<thead>
						<tr>
							<th scope="col" class="column-lkph-cover"><span class="screen-reader-text"><?php esc_html_e( 'Cover', 'like-photos' ); ?></span></th>
							<th scope="col" class="column-primary"><?php esc_html_e( 'Gallery', 'like-photos' ); ?></th>
							<th scope="col" class="column-lkph-site"><?php esc_html_e( 'On your site', 'like-photos' ); ?></th>
							<th scope="col" class="column-lkph-photos"><?php esc_html_e( 'Photos', 'like-photos' ); ?></th>
							<th scope="col" class="column-lkph-selection"><?php esc_html_e( 'Selection', 'like-photos' ); ?></th>
							<th scope="col" class="column-lkph-date"><?php esc_html_e( 'Created', 'like-photos' ); ?></th>
							<th scope="col" class="column-lkph-date"><?php esc_html_e( 'Expires', 'like-photos' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $items as $gallery ) {
							lkph_render_gallery_row( $gallery, lkph_is_gallery_listed( $gallery['id'], $choices ) );
						}
						?>
					</tbody>
				</table>

				<div class="lkph-save-bar">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'like-photos' ); ?></button>
					<span class="lkph-unsaved" role="status" hidden><?php esc_html_e( 'You have changes that are not saved yet.', 'like-photos' ); ?></span>
				</div>

				<?php // Keep this field last. The handler uses it to tell that the whole form arrived. ?>
				<input type="hidden" name="lkph_form_end" value="1">
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * One row of the galleries table.
 *
 * @param array $gallery Gallery data.
 * @param bool  $listed  Whether the gallery is ticked for the list on the site.
 * @return void
 */
function lkph_render_gallery_row( $gallery, $listed ) {
	$name        = lkph_gallery_name( $gallery );
	$results_url = lkph_admin_url( 'galleries', array( 'gallery' => $gallery['id'] ) );
	$has_link    = '' !== $gallery['url'];
	?>
	<tr>
		<td class="column-lkph-cover">
			<?php if ( '' !== $gallery['cover_url'] ) : ?>
				<img class="lkph-thumb" src="<?php echo esc_url( $gallery['cover_url'] ); ?>" alt="" width="72" height="48" loading="lazy" decoding="async">
			<?php else : ?>
				<span class="lkph-thumb lkph-thumb--empty dashicons dashicons-format-image" aria-hidden="true"></span>
			<?php endif; ?>
		</td>
		<td class="column-primary has-row-actions">
			<strong><a class="row-title" href="<?php echo esc_url( $results_url ); ?>"><?php echo esc_html( $name ); ?></a></strong>
			<?php if ( ! $has_link ) : ?>
				<p class="description"><?php esc_html_e( 'No public link yet, so this gallery is not shown on your site.', 'like-photos' ); ?></p>
			<?php endif; ?>
			<div class="row-actions visible">
				<span class="lkph-results"><a href="<?php echo esc_url( $results_url ); ?>"><?php esc_html_e( 'Results', 'like-photos' ); ?></a><?php echo $has_link ? ' | ' : ''; ?></span>
				<?php if ( $has_link ) : ?>
					<span class="view"><a href="<?php echo esc_url( $gallery['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open gallery', 'like-photos' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'like-photos' ); ?></span></a> | </span>
					<span class="hide-if-no-js"><button type="button" class="button-link" data-lkph-copy-text="<?php echo esc_attr( $gallery['url'] ); ?>"><?php esc_html_e( 'Copy link', 'like-photos' ); ?></button> | </span>
					<span class="hide-if-no-js"><button type="button" class="button-link" data-lkph-copy-text="<?php echo esc_attr( lkph_single_shortcode( $gallery['id'] ) ); ?>"><?php esc_html_e( 'Copy shortcode', 'like-photos' ); ?></button></span>
				<?php endif; ?>
			</div>
			<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'like-photos' ); ?></span></button>
		</td>
		<td class="column-lkph-site" data-colname="<?php esc_attr_e( 'On your site', 'like-photos' ); ?>">
			<label>
				<input type="checkbox" name="lkph_show[]" value="<?php echo esc_attr( $gallery['id'] ); ?>" <?php checked( $listed ); ?>>
				<span class="screen-reader-text">
					<?php
					printf(
						/* translators: %s: gallery name. */
						esc_html__( 'Show "%s" in the galleries list on your site', 'like-photos' ),
						esc_html( $name )
					);
					?>
				</span>
			</label>
		</td>
		<td class="column-lkph-photos" data-colname="<?php esc_attr_e( 'Photos', 'like-photos' ); ?>">
			<?php echo esc_html( number_format_i18n( $gallery['photo_count'] ) ); ?>
		</td>
		<td class="column-lkph-selection" data-colname="<?php esc_attr_e( 'Selection', 'like-photos' ); ?>">
			<?php
			if ( $gallery['clients_total'] > 0 ) {
				echo esc_html( lkph_clients_progress_text( $gallery['clients_finished'], $gallery['clients_total'] ) );
				echo '<br>';
				echo esc_html( lkph_selected_text( $gallery['selected_count'] ) );
			} else {
				esc_html_e( 'No clients yet', 'like-photos' );
			}
			?>
		</td>
		<td class="column-lkph-date" data-colname="<?php esc_attr_e( 'Created', 'like-photos' ); ?>">
			<?php echo esc_html( lkph_format_date( $gallery['created_at'] ) ); ?>
		</td>
		<td class="column-lkph-date" data-colname="<?php esc_attr_e( 'Expires', 'like-photos' ); ?>">
			<?php
			if ( $gallery['expires_at'] > 0 ) {
				echo esc_html( lkph_format_date( $gallery['expires_at'] ) );
			} else {
				esc_html_e( 'No end date', 'like-photos' );
			}
			?>
		</td>
	</tr>
	<?php
}

/**
 * "Clients finished: 2 of 3".
 *
 * @param int $finished Clients who finished selecting.
 * @param int $total    All clients of the gallery.
 * @return string
 */
function lkph_clients_progress_text( $finished, $total ) {
	return sprintf(
		/* translators: 1: clients who finished selecting, 2: all clients of the gallery. */
		__( 'Clients finished: %1$s of %2$s', 'like-photos' ),
		number_format_i18n( $finished ),
		number_format_i18n( $total )
	);
}

/**
 * "Selected photos: 24".
 *
 * @param int $count Number of selected photos.
 * @return string
 */
function lkph_selected_text( $count ) {
	return sprintf(
		/* translators: %s: number of selected photos. */
		__( 'Selected photos: %s', 'like-photos' ),
		number_format_i18n( $count )
	);
}

/**
 * The results of one gallery: who selected what.
 *
 * @param string $gallery_id Gallery ID. Empty when the address was not valid.
 * @return void
 */
function lkph_render_results_view( $gallery_id ) {
	$result  = lkph_get_results( $gallery_id );
	$data    = is_array( $result['data'] ) ? $result['data'] : null;
	$gallery = $data ? $data['gallery'] : null;
	$clients = $data ? $data['clients'] : array();

	$finished  = 0;
	$has_files = false;

	foreach ( $clients as $client ) {
		if ( $client['finished'] ) {
			++$finished;
		}

		if ( ! empty( $client['filenames'] ) ) {
			$has_files = true;
		}
	}
	?>
	<div class="wrap lkph-wrap">
		<h1 class="wp-heading-inline">
			<?php
			if ( $gallery ) {
				printf(
					/* translators: %s: gallery name. */
					esc_html__( 'Results: %s', 'like-photos' ),
					esc_html( lkph_gallery_name( $gallery ) )
				);
			} else {
				esc_html_e( 'Gallery results', 'like-photos' );
			}
			?>
		</h1>
		<?php
		if ( '' !== $gallery_id ) {
			lkph_render_refresh_form( 'results', $gallery_id, 'page-title-action' );
		}
		?>
		<hr class="wp-header-end">
		<?php lkph_render_notices(); ?>

		<p><a href="<?php echo esc_url( lkph_admin_url( 'galleries' ) ); ?>">&larr; <?php esc_html_e( 'All galleries', 'like-photos' ); ?></a></p>

		<?php lkph_render_result_error( $result ); ?>

		<?php if ( $gallery ) : ?>
			<p class="lkph-meta">
				<?php
				printf(
					/* translators: %s: number of photos. */
					esc_html__( 'Photos in the gallery: %s', 'like-photos' ),
					esc_html( number_format_i18n( $gallery['photo_count'] ) )
				);

				if ( ! empty( $clients ) ) {
					echo ' &middot; ' . esc_html( lkph_clients_progress_text( $finished, count( $clients ) ) );
				}
				?>
				<?php if ( '' !== $gallery['url'] ) : ?>
					&middot;
					<a href="<?php echo esc_url( $gallery['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open gallery', 'like-photos' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'like-photos' ); ?></span></a>
					<span class="hide-if-no-js">
						&middot;
						<button type="button" class="button-link" data-lkph-copy-text="<?php echo esc_attr( $gallery['url'] ); ?>"><?php esc_html_e( 'Copy link', 'like-photos' ); ?></button>
					</span>
				<?php endif; ?>
				<?php if ( $result['time'] > 0 ) : ?>
					&middot; <?php echo esc_html( lkph_updated_text( $result['time'] ) ); ?>
				<?php endif; ?>
			</p>

			<?php if ( empty( $clients ) ) : ?>
				<div class="card lkph-card">
					<h2 class="title"><?php esc_html_e( 'No clients yet', 'like-photos' ); ?></h2>
					<p><?php esc_html_e( 'Send the gallery link to your client. Their selection will appear here.', 'like-photos' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $has_files ) : ?>
				<div class="lkph-copy-options hide-if-no-js">
					<label for="lkph-copy-separator"><?php esc_html_e( 'Copy file names', 'like-photos' ); ?></label>
					<select id="lkph-copy-separator">
						<option value="comma"><?php esc_html_e( 'separated by commas', 'like-photos' ); ?></option>
						<option value="space"><?php esc_html_e( 'separated by spaces', 'like-photos' ); ?></option>
						<option value="newline"><?php esc_html_e( 'one per line', 'like-photos' ); ?></option>
					</select>
					<label for="lkph-copy-noext">
						<input type="checkbox" id="lkph-copy-noext">
						<?php esc_html_e( 'without the file extension (.jpg)', 'like-photos' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Paste the list into the search box of your photo software to find the selected photos. Most programs understand commas or spaces. Remove the extension if you search among RAW files.', 'like-photos' ); ?></p>
				</div>
			<?php endif; ?>

			<?php
			foreach ( $clients as $index => $client ) {
				lkph_render_client_card( $client, $index );
			}
			?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * One client: status, message, file names.
 *
 * @param array $client Client data.
 * @param int   $index  Position in the list, used for element IDs.
 * @return void
 */
function lkph_render_client_card( $client, $index ) {
	$field_id = 'lkph-files-' . (int) $index;
	$email    = '' !== $client['email'] ? $client['email'] : __( 'Client without an email', 'like-photos' );
	?>
	<div class="card lkph-card lkph-client">
		<h2 class="title"><?php echo esc_html( $email ); ?></h2>

		<p class="lkph-client-status">
			<?php if ( $client['finished'] ) : ?>
				<span class="lkph-status lkph-status--done">
					<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<?php esc_html_e( 'Finished selecting', 'like-photos' ); ?>
				</span>
				<?php if ( $client['finished_at'] > 0 ) : ?>
					&middot; <?php echo esc_html( lkph_format_date( $client['finished_at'], true ) ); ?>
				<?php endif; ?>
			<?php else : ?>
				<span class="lkph-status">
					<span class="dashicons dashicons-clock" aria-hidden="true"></span>
					<?php esc_html_e( 'Still selecting', 'like-photos' ); ?>
				</span>
			<?php endif; ?>
			&middot; <?php echo esc_html( lkph_selected_text( $client['selected_count'] ) ); ?>
		</p>

		<?php if ( '' !== $client['message'] ) : ?>
			<p class="lkph-message-label"><strong><?php esc_html_e( 'Message from the client', 'like-photos' ); ?></strong></p>
			<blockquote class="lkph-message"><?php echo nl2br( esc_html( $client['message'] ) ); ?></blockquote>
		<?php endif; ?>

		<?php if ( ! empty( $client['filenames'] ) ) : ?>
			<p>
				<label for="<?php echo esc_attr( $field_id ); ?>"><strong><?php esc_html_e( 'File names of the selected photos', 'like-photos' ); ?></strong></label>
			</p>
			<textarea id="<?php echo esc_attr( $field_id ); ?>" class="large-text code lkph-filenames" rows="4" readonly><?php echo esc_textarea( implode( "\n", $client['filenames'] ) ); ?></textarea>
			<p class="hide-if-no-js">
				<button type="button" class="button button-primary" data-lkph-copy-target="<?php echo esc_attr( $field_id ); ?>"><?php esc_html_e( 'Copy file names', 'like-photos' ); ?></button>
			</p>
		<?php elseif ( $client['finished'] ) : ?>
			<p class="description"><?php esc_html_e( 'like.photos did not send any file names for this client.', 'like-photos' ); ?></p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'File names appear here after the client finishes selecting.', 'like-photos' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
