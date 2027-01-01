import { createElement as el } from '@wordpress/element';
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * The editor shows exactly what PHP renders on the site.
 * `Disabled` keeps the cards from opening while the page is being edited.
 */
export default function GalleriesEdit() {
	return el(
		'div',
		useBlockProps(),
		el(
			Disabled,
			null,
			el( ServerSideRender, { block: 'like-photos/galleries' } )
		)
	);
}
