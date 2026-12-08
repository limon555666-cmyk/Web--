import hooks from 'eslint-plugin-react-hooks';

export default [{
  files: ['src/**/*.jsx', 'src/**/*.js'],
  languageOptions: { parserOptions: { ecmaFeatures: { jsx: true } } },
  plugins: { 'react-hooks': hooks },
  rules: { ...hooks.configs.recommended.rules, 'no-unreachable': 'error', 'no-dupe-keys': 'error' }
}];
