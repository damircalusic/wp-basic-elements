/**
 * ESLint flat config (ESLint 9 no longer reads "eslintConfig" in package.json).
 *
 * Extends the @wordpress/scripts default, which `wp-scripts lint-js` would otherwise use on its own.
 */
const wordpressConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...wordpressConfig,
	{
		languageOptions: {
			globals: {
				wp: 'readonly',
			},
		},
		rules: {
			'no-console': 'warn',
			'no-alert': 'warn',
			'no-unused-vars': 'warn',
		},
	},
];
