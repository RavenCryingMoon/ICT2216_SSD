const js = require("@eslint/js");
const globals = require("globals");

module.exports = [
  {
    ignores: [
      "vendor/**",
      "node_modules/**",
      "dependency-check-report/**",
      "coverage/**"
    ]
  },

  {
    files: ["eslint.config.js"],
    languageOptions: {
      globals: {
        ...globals.node
      }
    }
  },

  js.configs.recommended,

  {
    files: ["js/**/*.js"],
    languageOptions: {
      ecmaVersion: 2022,
      sourceType: "script",
      globals: {
        ...globals.browser,
        ...globals.jquery,
        bootstrap: "readonly"
      }
    },
    rules: {
      "no-unused-vars": "warn",
      "no-undef": "warn",
      "preserve-caught-error": "off"
    }
  }
];