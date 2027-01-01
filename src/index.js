/**
 * Like Photos blocks for the editor.
 *
 * Written without JSX on purpose. A JSX build depends on `react-jsx-runtime`,
 * which WordPress only ships since 6.6, and this plugin supports 6.0.
 */
import { registerBlockType } from '@wordpress/blocks';

import galleriesMetadata from './galleries/block.json';
import GalleriesEdit from './galleries/edit';
import galleryMetadata from './gallery/block.json';
import GalleryEdit from './gallery/edit';

// Both blocks are rendered by PHP, so nothing is saved into the post content.
const save = () => null;

registerBlockType( galleriesMetadata, { edit: GalleriesEdit, save } );
registerBlockType( galleryMetadata, { edit: GalleryEdit, save } );
