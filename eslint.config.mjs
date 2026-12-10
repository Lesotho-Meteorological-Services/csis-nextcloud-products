// ESLint flat config. Run with `npm run lint`.
import js from '@eslint/js'
import globals from 'globals'

export default [
	{
		// Build output, dependencies and binary resources are not linted.
		ignores: ['js/**', 'node_modules/**', 'vendor/**', 'resources/**', 'img/**'],
	},
	js.configs.recommended,
	{
		files: ['src/**/*.js'],
		languageOptions: {
			ecmaVersion: 2022,
			sourceType: 'module',
			globals: {
				...globals.browser,
				OC: 'readonly',
				OCA: 'readonly',
			},
		},
		rules: {
			// Errors and warnings are useful in the browser console; debug logging is not.
			'no-console': ['error', { allow: ['warn', 'error'] }],
			'no-unused-vars': ['error', { args: 'after-used', caughtErrors: 'none' }],
			eqeqeq: ['error', 'always'],
			'prefer-const': 'error',
		},
	},
	{
		files: ['webpack.config.js'],
		languageOptions: { sourceType: 'commonjs', globals: globals.node },
	},
	{
		files: ['eslint.config.mjs'],
		languageOptions: { sourceType: 'module', globals: globals.node },
	},
	{
		// Tests run in Node with a jsdom window installed on globalThis.
		files: ['tests/js/**/*.mjs'],
		languageOptions: { sourceType: 'module', globals: { ...globals.node, ...globals.browser } },
	},
]
