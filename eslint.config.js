import js from '@eslint/js';
import globals from 'globals';

// Lints our browser code (geogalleries.backend/resources/js, ES modules bundled by Vite) and the CI/E2E scripts.
// CI runs this report-only for now (see .github/workflows/ci-cd.yml); the rules are the target standard.
export default [
	{ ignores: [ 'node_modules/', 'playwright-report/', 'test-results/', 'geogalleries.backend/vendor/', 'geogalleries.backend/node_modules/', 'geogalleries.backend/public/build/' ] },
	js.configs.recommended,
	{
		files: [ 'geogalleries.backend/resources/js/**/*.js' ],
		languageOptions: { ecmaVersion: 'latest', sourceType: 'module', globals: { ...globals.browser } },
		rules: { eqeqeq: 'error', 'prefer-const': 'error', 'no-var': 'error' },
	},
	{
		files: [ 'tests/**', 'scripts/**', '*.config.js', 'geogalleries.backend/vite.config.js' ],
		languageOptions: { sourceType: 'module', globals: { ...globals.node } },
	},
];
