/**
 * ESLint for the plugin's own JavaScript. Run it with: npm run lint:js
 */
const defaults = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaults,
	{
		ignores: [ '**/dist/**' ],
	},
	{
		settings: {
			// WordPress provides these packages at run time, so they are not in package.json.
			'import/core-modules': [
				'@wordpress/api-fetch',
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/server-side-render',
			],
		},
	},
];
