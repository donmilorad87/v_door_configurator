import js from '@eslint/js'
import globals from 'globals'
import reactHooks from 'eslint-plugin-react-hooks'
import reactRefresh from 'eslint-plugin-react-refresh'
import tseslint from 'typescript-eslint'
import { globalIgnores } from 'eslint/config'

export default tseslint.config([
	globalIgnores(['dist']),
	{
		files: ['**/*.{ts,tsx}'],
		extends: [
			js.configs.recommended,
			tseslint.configs.recommended,
			reactHooks.configs['recommended-latest'],
			reactRefresh.configs.vite
		],
		languageOptions: {
			ecmaVersion: 2020,
			globals: globals.browser,
		},
		plugins: {},
		rules: {
			// TypeScript-specific rules
			'@typescript-eslint/no-unused-vars': [
				'warn',
				{
					argsIgnorePattern: '^_',
					varsIgnorePattern: '^_',
					caughtErrorsIgnorePattern: '^_',
					destructuredArrayIgnorePattern: '^_',
				}
			],
			// Other common TypeScript rules you might want:
			'@typescript-eslint/explicit-function-return-type': 'off',
			'@typescript-eslint/no-explicit-any': 'off',
			"@typescript-eslint/no-unused-expressions": "off",
			"@typescript-eslint/no-unsafe-function-type": "off",

			// React Hooks rules
			'react-hooks/rules-of-hooks': 'error',
			'react-hooks/exhaustive-deps': 'off',

			// Disable the base rule
			'no-unused-vars': 'off',

			// Tailwind CSS rules (customize as needed)
			'tailwindcss/classnames-order': 'warn', // Sorts classes (optional)
			'tailwindcss/enforces-negative-arbitrary-values': 'error',
			'tailwindcss/no-arbitrary-value': 'off', // Allow arbitrary values like `w-[200px]
		}
	},
])
