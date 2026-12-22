/** @type {import('jest').Config} **/
module.exports = {
	testEnvironment: "jsdom",
	preset: "ts-jest",
	transform: {
		"^.+\\.(ts|tsx)$": [
			"babel-jest",
			{
				presets: [
					["@babel/preset-env", { targets: { node: "current" } }],
					"@babel/preset-typescript",
				],
			},
		],
		"^.+\\.(js|jsx)$": [
			"babel-jest",
			{
				presets: [["@babel/preset-env", { targets: { node: "current" } }]],
			},
		],
	},
	moduleNameMapper: {
		"^!!raw-loader!(.*)$": "<rootDir>/jest-raw-loader.js",
	},
	transformIgnorePatterns: ["node_modules/(?!(@helsingborg-stad|parsel-js)/)"],
	testPathIgnorePatterns: [
		"/node_modules/",
		"/assets/dist/",
		"/vendor/",
		"<rootDir>/Styleguide/",
		// Run with node --test by `npm run test:blocks`.
		"/build/",
		// Validates built CSS, so it runs after a build via `npm run test:css-validator`.
		"/source/validators/CssBuiltOutputValidation\\.test\\.ts$",
	],
};
