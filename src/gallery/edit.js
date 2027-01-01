import {
	createElement as el,
	Fragment,
	useEffect,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	Disabled,
	PanelBody,
	Placeholder,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import apiFetch from '@wordpress/api-fetch';

/**
 * Loads gallery names for the picker from this site (never from like.photos directly).
 */
function useGalleries() {
	const [ state, setState ] = useState( {
		loading: true,
		connected: true,
		galleries: [],
		message: '',
		settingsUrl: '',
	} );

	useEffect( () => {
		let active = true;

		apiFetch( { path: '/lkph/v1/galleries' } )
			.then( ( data ) => {
				if ( active ) {
					setState( {
						loading: false,
						connected: !! data.connected,
						galleries: Array.isArray( data.galleries )
							? data.galleries
							: [],
						message: data.message || '',
						settingsUrl: data.settingsUrl || '',
					} );
				}
			} )
			.catch( () => {
				if ( active ) {
					setState( {
						loading: false,
						connected: true,
						galleries: [],
						message: __(
							'Could not load your galleries. Reload the page and try again.',
							'like-photos'
						),
						settingsUrl: '',
					} );
				}
			} );

		return () => {
			active = false;
		};
	}, [] );

	return state;
}

export default function GalleryEdit( { attributes, setAttributes } ) {
	const { galleryId } = attributes;
	const blockProps = useBlockProps();
	const { loading, connected, galleries, message, settingsUrl } =
		useGalleries();

	const options = [
		{ value: '', label: __( 'Choose a gallery', 'like-photos' ) },
		...galleries.map( ( gallery ) => ( {
			value: gallery.id,
			label: gallery.hasUrl
				? gallery.name
				: sprintf(
						/* translators: %s: gallery name. */
						__( '%s (no public link yet)', 'like-photos' ),
						gallery.name
					),
			disabled: ! gallery.hasUrl,
		} ) ),
	];

	// Keep a gallery that is no longer in the list selectable, so the choice is not lost silently.
	if (
		galleryId &&
		! loading &&
		! galleries.some( ( gallery ) => gallery.id === galleryId )
	) {
		options.push( {
			value: galleryId,
			label: __( 'Gallery that is not available now', 'like-photos' ),
		} );
	}

	let picker;

	if ( loading ) {
		picker = el( Spinner, null );
	} else if ( ! connected ) {
		picker = el(
			Fragment,
			null,
			el(
				'p',
				null,
				__( 'Connect your like.photos account first.', 'like-photos' )
			),
			settingsUrl
				? el(
						Button,
						{ variant: 'primary', href: settingsUrl },
						__( 'Open the plugin settings', 'like-photos' )
					)
				: null
		);
	} else if ( ! galleries.length ) {
		picker = el(
			'p',
			null,
			message ||
				__(
					'You have no active galleries yet. Create one on like.photos first.',
					'like-photos'
				)
		);
	} else {
		picker = el( SelectControl, {
			label: __( 'Gallery', 'like-photos' ),
			value: galleryId,
			options,
			onChange: ( value ) => setAttributes( { galleryId: value } ),
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	if ( ! galleryId ) {
		return el(
			'div',
			blockProps,
			el(
				Placeholder,
				{
					icon: 'format-image',
					label: __( 'Like Photos: Single Gallery', 'like-photos' ),
					instructions: __(
						'Choose the gallery to show as a card.',
						'like-photos'
					),
				},
				picker
			)
		);
	}

	// Once a gallery is chosen, the sidebar is where it can be changed.
	const inspector = el(
		InspectorControls,
		null,
		el( PanelBody, { title: __( 'Gallery', 'like-photos' ) }, picker )
	);

	return el(
		Fragment,
		null,
		inspector,
		el(
			'div',
			blockProps,
			el(
				Disabled,
				null,
				el( ServerSideRender, {
					block: 'like-photos/gallery',
					attributes: { galleryId },
				} )
			)
		)
	);
}
