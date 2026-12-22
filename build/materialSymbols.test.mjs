import assert from "node:assert/strict";
import { mkdirSync, mkdtempSync, rmSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { test } from "node:test";
import { findMaterialSymbols } from "./materialSymbols.mjs";

test("resolve Material Symbols from the nearest Composer installation", (t) => {
	const root = mkdtempSync(join(tmpdir(), "municipio-icons-"));
	t.after(() => rmSync(root, { recursive: true, force: true }));
	const theme = join(root, "wp-content/themes/municipio");
	const icons = "vendor/helsingborg-stad/material-design-icons-json-svg-font-reduced";
	mkdirSync(join(theme, "vendor"), { recursive: true });
	assert.throws(() => findMaterialSymbols(theme), /outlined\/400.*composer install/);

	mkdirSync(join(root, icons, "outlined/400"), { recursive: true });
	assert.equal(findMaterialSymbols(theme), join(root, icons));

	mkdirSync(join(theme, icons, "outlined/400"), { recursive: true });
	assert.equal(findMaterialSymbols(theme), join(theme, icons));
});
