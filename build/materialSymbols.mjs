import { existsSync } from "node:fs";
import { dirname, join } from "node:path";

const packageName = "helsingborg-stad/material-design-icons-json-svg-font-reduced";

// Composer may own the dependencies in Municipio itself or in a parent project.
export function findMaterialSymbols(themeRoot = dirname(import.meta.dirname)) {
	for (let dir = themeRoot; ; dir = dirname(dir)) {
		const candidate = join(dir, "vendor", packageName);
		if (existsSync(join(candidate, "outlined", "400"))) return candidate;
		if (dir === dirname(dir)) break;
	}

	throw new Error(
		`Missing vendor/${packageName}/outlined/400 in ${themeRoot} or its ancestors. Run composer install in the project root.`,
	);
}
