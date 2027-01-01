<?php
/**
 * Which galleries appear in the galleries list on the site.
 *
 * The choice is kept in WordPress, because like.photos does not know about it.
 * By default nothing is listed: a gallery appears only after it was ticked on the
 * Galleries screen. A gallery that is placed on a page by itself (single gallery
 * block or shortcode) is always shown, because placing it is already a decision.
 *
 * @package LikePhotos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The choices of a site that has not chosen anything yet.
 *
 * @return array
 */
function lkph_visibility_defaults() {
	return array(
		// True: galleries that were never ticked or unticked are listed as well.
		'auto'    => false,
		// Gallery IDs that were ticked.
		'show'    => array(),
		// Gallery IDs that were unticked.
		'hide'    => array(),
		// Fingerprint of the account the choices belong to.
		'account' => '',
	);
}

/**
 * Cleans a list of gallery IDs.
 *
 * @param mixed $ids Raw list.
 * @return string[]
 */
function lkph_clean_id_list( $ids ) {
	$clean = array();

	if ( is_array( $ids ) ) {
		foreach ( $ids as $id ) {
			$id = lkph_clean_id( $id );

			if ( '' !== $id ) {
				$clean[ $id ] = true;
			}
		}
	}

	return array_map( 'strval', array_keys( $clean ) );
}

/**
 * Reads the saved choices.
 *
 * @return array See lkph_visibility_defaults().
 */
function lkph_get_visibility() {
	$saved   = get_option( 'lkph_site_galleries', array() );
	$saved   = is_array( $saved ) ? $saved : array();
	$choices = lkph_visibility_defaults();

	$choices['auto']    = ! empty( $saved['auto'] );
	$choices['show']    = lkph_clean_id_list( isset( $saved['show'] ) ? $saved['show'] : array() );
	$choices['hide']    = lkph_clean_id_list( isset( $saved['hide'] ) ? $saved['hide'] : array() );
	$choices['account'] = isset( $saved['account'] ) && is_string( $saved['account'] ) ? $saved['account'] : '';

	return $choices;
}

/**
 * Saves the choices.
 *
 * @param array $choices See lkph_visibility_defaults().
 * @return void
 */
function lkph_save_visibility( $choices ) {
	$choices = is_array( $choices ) ? $choices : array();

	update_option(
		'lkph_site_galleries',
		array(
			'auto'    => ! empty( $choices['auto'] ),
			'show'    => lkph_clean_id_list( isset( $choices['show'] ) ? $choices['show'] : array() ),
			'hide'    => lkph_clean_id_list( isset( $choices['hide'] ) ? $choices['hide'] : array() ),
			'account' => isset( $choices['account'] ) && is_string( $choices['account'] ) ? $choices['account'] : '',
		),
		false
	);
}

/**
 * A short fingerprint of an account, to tell whether the choices belong to it.
 *
 * @param string $email Account email.
 * @return string
 */
function lkph_account_fingerprint( $email ) {
	$email = strtolower( trim( (string) $email ) );

	return '' === $email ? '' : md5( $email );
}

/**
 * Makes sure the saved choices belong to the account that was just connected.
 * Choices made for another account are dropped, so nothing becomes public by accident.
 *
 * @param array $account Account data from lkph_fetch_account().
 * @return void
 */
function lkph_bind_visibility_to_account( $account ) {
	$fingerprint = lkph_account_fingerprint( isset( $account['email'] ) ? $account['email'] : '' );
	$choices     = lkph_get_visibility();

	if ( $choices['account'] !== $fingerprint ) {
		$choices            = lkph_visibility_defaults();
		$choices['account'] = $fingerprint;
	}

	lkph_save_visibility( $choices );
}

/**
 * Whether a gallery is in the galleries list on the site.
 *
 * @param string     $gallery_id Gallery ID.
 * @param array|null $choices    Saved choices. Null to read them.
 * @return bool
 */
function lkph_is_gallery_listed( $gallery_id, $choices = null ) {
	if ( null === $choices ) {
		$choices = lkph_get_visibility();
	}

	$gallery_id = (string) $gallery_id;

	if ( in_array( $gallery_id, $choices['show'], true ) ) {
		return true;
	}

	if ( in_array( $gallery_id, $choices['hide'], true ) ) {
		return false;
	}

	return (bool) $choices['auto'];
}

/**
 * Galleries for the galleries list: they have a public link and they are ticked.
 *
 * Never returns an error. When something is wrong the list is simply empty.
 *
 * @return array
 */
function lkph_get_listed_galleries() {
	$choices = lkph_get_visibility();
	$show    = array_fill_keys( $choices['show'], true );
	$hide    = array_fill_keys( $choices['hide'], true );
	$items   = array();

	foreach ( lkph_get_public_galleries() as $gallery ) {
		$gallery_id = $gallery['id'];

		if ( isset( $show[ $gallery_id ] ) || ( $choices['auto'] && ! isset( $hide[ $gallery_id ] ) ) ) {
			$items[] = $gallery;
		}
	}

	return $items;
}
