const baseConfig = require("./jest.config.js");

const validatorTest = "CssBuiltOutputValidation";

/**
 * Runs only the built CSS validator, which the default jest run ignores
 * because it needs a build first.
 *
 * @type {import('jest').Config}
 **/
module.exports = {
	...baseConfig,
	testMatch: [`<rootDir>/source/validators/${validatorTest}.test.ts`],
	testPathIgnorePatterns: baseConfig.testPathIgnorePatterns.filter((pattern) => !pattern.includes(validatorTest)),
};
