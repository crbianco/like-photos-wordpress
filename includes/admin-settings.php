<?php
/**
 * Admin: the settings screen (connect, account, how to show galleries).
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Readable plan name.
 *
 * @param string $plan "FREE", "PRO" or "STUDIO".
 * @return string
 */
function lkph_plan_label( $plan ) {
	switch ( $plan ) {
		case 'FREE':
			return _x( 'Free', 'plan name', 'like-photos' );

		case 'PRO':
			return _x( 'Pro', 'plan name', 'like-photos' );

		case 'STUDIO':
			return _x( 'Studio', 'plan name', 'like-photos' );
	}

	return $plan;
}

/**
 * "120 of 500 used" or "120 used, no limit".
 *
 * @param int      $used  How many are used.
 * @param int|null $limit The plan limit. Null means unlimited.
 * @return string
 */
function lkph_usage_text( $used, $limit ) {
	if ( null === $limit ) {
		return sprintf(
			/* translators: %s: number of photos or galleries in use. */
			__( '%s used, no limit', 'like-photos' ),
			number_format_i18n( $used )
		);
	}

	return sprintf(
		/* translators: 1: number in use, 2: plan limit. */
		__( '%1$s of %2$s used', 'like-photos' ),
		number_format_i18n( $used ),
		number_format_i18n( $limit )
	);
}

/**
 * The settings screen.
 *
 * @return void
 */
function lkph_render_settings_page() {
	if ( ! current_user_can( lkph_capability() ) ) {
		return;
	}
	?>
	<div class="wrap lkph-wrap">
		<h1><?php esc_html_e( 'Like Photos Settings', 'like-photos' ); ?></h1>
		<?php
		lkph_render_notices();

		if ( ! lkph_is_connected() ) {
			lkph_render_connect_card();
		} elseif ( lkph_is_key_invalid() ) {
			lkph_render_invalid_key_card();
		} else {
			lkph_render_account_card();
			lkph_render_howto_card();
		}
		?>
		<p class="description lkph-legal">
			<?php esc_html_e( 'This plugin connects your site to like.photos. Your server sends your key to like.photos to read your account and galleries. Photos stay on like.photos.', 'like-photos' ); ?>
			<a href="<?php echo esc_url( LKPH_TERMS_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Terms', 'like-photos' ); ?></a>
			&middot;
			<a href="<?php echo esc_url( LKPH_PRIVACY_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy', 'like-photos' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * The two steps: get a key, paste it.
 *
 * @return void
 */
function lkph_render_connect_steps() {
	?>
	<h3><?php esc_html_e( 'Step 1. Get your key', 'like-photos' ); ?></h3>
	<p><?php esc_html_e( 'Sign in to like.photos, or create a free account, and copy your personal key.', 'like-photos' ); ?></p>
	<p>
		<a class="button" href="<?php echo esc_url( LKPH_CONNECT_URL ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Get your key', 'like-photos' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'like-photos' ); ?></span>
			<span class="dashicons dashicons-external lkph-icon" aria-hidden="true"></span>
		</a>
	</p>

	<h3><?php esc_html_e( 'Step 2. Paste the key here', 'like-photos' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="lkph-connect-form">
		<input type="hidden" name="action" value="lkph_connect">
		<?php wp_nonce_field( 'lkph_connect', 'lkph_connect_nonce' ); ?>
		<p>
			<label for="lkph_api_key" class="screen-reader-text"><?php esc_html_e( 'Your like.photos key', 'like-photos' ); ?></label>
			<input type="text" id="lkph_api_key" name="lkph_api_key" value="" class="regular-text code" placeholder="lkp_" autocomplete="off" autocapitalize="off" spellcheck="false" required>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Verify', 'like-photos' ); ?></button>
		</p>
		<p class="description"><?php esc_html_e( 'The key starts with lkp_. It is saved on this site and only your server uses it, to read your galleries from like.photos.', 'like-photos' ); ?></p>
	</form>
	<?php
}

/**
 * Card shown before the site is connected.
 *
 * @return void
 */
function lkph_render_connect_card() {
	?>
	<div class="card lkph-card">
		<h2 class="title"><?php esc_html_e( 'Connect your like.photos account', 'like-photos' ); ?></h2>
		<p><?php esc_html_e( 'Your client galleries live on like.photos. Connect once and they appear on this site. Photos are not copied here.', 'like-photos' ); ?></p>
		<?php lkph_render_connect_steps(); ?>
	</div>
	<?php
}

/**
 * Card shown when like.photos rejected the saved key.
 *
 * @return void
 */
function lkph_render_invalid_key_card() {
	?>
	<div class="card lkph-card">
		<h2 class="title"><?php esc_html_e( 'The saved key stopped working', 'like-photos' ); ?></h2>
		<?php
		lkph_print_notice(
			'error',
			__( 'like.photos no longer accepts the saved key, so your galleries are hidden on this site. Get your key again and paste it below.', 'like-photos' ),
			'',
			true
		);
		?>
		<p>
			<?php
			printf(
				/* translators: %s: the saved key with most characters hidden. */
				esc_html__( 'Saved key: %s', 'like-photos' ),
				'<code>' . esc_html( lkph_mask_api_key( lkph_get_api_key() ) ) . '</code>'
			);
			?>
		</p>
		<?php lkph_render_connect_steps(); ?>
		<div class="lkph-actions">
			<?php
			lkph_render_refresh_form( 'account', '', 'button' );
			lkph_render_disconnect_form();
			?>
		</div>
		<p class="description"><?php esc_html_e( '"Refresh" checks the saved key once more.', 'like-photos' ); ?></p>
	</div>
	<?php
}

/**
 * The "Disconnect" button as its own small form.
 *
 * @return void
 */
function lkph_render_disconnect_form() {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lkph-inline-form" data-lkph-confirm="disconnect">
		<input type="hidden" name="action" value="lkph_disconnect">
		<?php wp_nonce_field( 'lkph_disconnect', 'lkph_disconnect_nonce' ); ?>
		<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Disconnect', 'like-photos' ); ?></button>
	</form>
	<?php
}

/**
 * Card shown when the site is connected: account, plan, usage.
 *
 * @return void
 */
function lkph_render_account_card() {
	$result  = lkph_get_account();
	$account = is_array( $result['data'] ) ? $result['data'] : null;

	// The check above may have found out that the key no longer works.
	if ( lkph_is_key_invalid() ) {
		lkph_render_invalid_key_card();
		return;
	}
	?>
	<div class="card lkph-card">
		<h2 class="title">
			<span class="dashicons dashicons-yes-alt lkph-ok" aria-hidden="true"></span>
			<?php esc_html_e( 'Connected to like.photos', 'like-photos' ); ?>
		</h2>

		<?php
		if ( $result['error'] instanceof WP_Error ) {
			$suffix = '';

			if ( $account ) {
				$suffix = sprintf(
					/* translators: %s: time span, for example "12 minutes". */
					__( 'Showing the details saved %s ago.', 'like-photos' ),
					human_time_diff( $result['time'], time() )
				);
			}

			lkph_render_error( $result['error'], $suffix );
		}
		?>

		<table class="form-table lkph-account" role="presentation">
			<tbody>
				<?php if ( $account ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Account', 'like-photos' ); ?></th>
						<td><?php echo esc_html( $account['email'] ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Plan', 'like-photos' ); ?></th>
						<td><?php echo esc_html( lkph_plan_label( $account['plan'] ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Photos', 'like-photos' ); ?></th>
						<td><?php echo esc_html( lkph_usage_text( $account['photos_used'], $account['photos_limit'] ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Galleries', 'like-photos' ); ?></th>
						<td><?php echo esc_html( lkph_usage_text( $account['galleries_used'], $account['galleries_limit'] ) ); ?></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Key', 'like-photos' ); ?></th>
					<td><code><?php echo esc_html( lkph_mask_api_key( lkph_get_api_key() ) ); ?></code></td>
				</tr>
			</tbody>
		</table>

		<?php if ( LKPH_SHOW_OFFER && $account && 'FREE' === $account['plan'] ) : ?>
			<div class="notice notice-info inline lkph-offer">
				<p>
					<strong><?php esc_html_e( 'Pro: $49 for the first year, then $79/year', 'like-photos' ); ?></strong>
					<a href="<?php echo esc_url( LKPH_OFFER_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the plans', 'like-photos' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'like-photos' ); ?></span></a>
				</p>
			</div>
		<?php endif; ?>

		<div class="lkph-actions">
			<?php
			lkph_render_refresh_form( 'account', '', 'button' );
			lkph_render_disconnect_form();
			?>
			<?php if ( $result['time'] > 0 ) : ?>
				<span class="description"><?php echo esc_html( lkph_updated_text( $result['time'] ) ); ?></span>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Card that explains how to put galleries on a page.
 *
 * @return void
 */
function lkph_render_howto_card() {
	?>
	<div class="card lkph-card">
		<h2 class="title"><?php esc_html_e( 'Show galleries on your site', 'like-photos' ); ?></h2>

		<h3><?php esc_html_e( 'A page with your galleries', 'like-photos' ); ?></h3>
		<p><?php esc_html_e( 'Open a page in the editor and add the block "Like Photos: Client Galleries". If you use the classic editor, paste this shortcode instead:', 'like-photos' ); ?></p>
		<p>
			<code>[like_photos_galleries]</code>
			<button type="button" class="button button-small hide-if-no-js" data-lkph-copy-text="[like_photos_galleries]"><?php esc_html_e( 'Copy', 'like-photos' ); ?></button>
		</p>
		<p>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: address of the Galleries screen. */
					__( 'The page shows only the galleries you tick on the <a href="%s">Galleries</a> screen. Until you tick one, the page stays empty.', 'like-photos' ),
					esc_url( lkph_admin_url( 'galleries' ) )
				),
				array( 'a' => array( 'href' => array() ) )
			);
			?>
		</p>

		<h3><?php esc_html_e( 'One gallery', 'like-photos' ); ?></h3>
		<p>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: address of the Galleries screen. */
					__( 'Add the block "Like Photos: Single Gallery" and choose the gallery. Or copy a ready shortcode on the <a href="%s">Galleries</a> screen. A gallery you place this way is always shown, ticked or not.', 'like-photos' ),
					esc_url( lkph_admin_url( 'galleries' ) )
				),
				array( 'a' => array( 'href' => array() ) )
			);
			?>
		</p>

		<p class="description"><?php esc_html_e( 'A card opens the gallery on like.photos in a new tab. Galleries without a public link are skipped. Everyone who can open the page sees the names and covers of the galleries on it.', 'like-photos' ); ?></p>
	</div>
	<?php
}
