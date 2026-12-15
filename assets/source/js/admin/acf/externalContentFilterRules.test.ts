const ruleRow = (prefix: string | null, path = "") => {
	const name = (key: string) => (prefix ? ` name="${prefix}[${key}]"` : "");
	return `<tr class="mun-filter-rules__rule">
		<td><input type="text" data-key="property_path"${name("property_path")} value="${path}"></td>
		<td><select data-key="operator"${name("operator")}><option value="EQUALS">is</option></select></td>
		<td><input type="text" data-key="value"${name("value")} value=""></td>
		<td><button type="button" class="button mun-filter-rules__add-rule">or</button>
		<button type="button" class="button-link mun-filter-rules__remove-rule"></button></td>
	</tr>`;
};

const fieldHtml = (name: string, groups: string[][]) => `
	<div class="mun-filter-rules" data-first-heading="Import objects if" data-and-heading="and">
		<input type="hidden" name="${name}" value="">
		<div class="mun-filter-rules__groups">
			${groups
				.map(
					(rules, g) => `<div class="mun-filter-rules__group">
						<h4 class="mun-filter-rules__heading">${g === 0 ? "Import objects if" : "and"}</h4>
						<table class="mun-filter-rules__rules"><tbody>
							${rules.map((path, r) => ruleRow(`${name}[${g}][${r}]`, path)).join("")}
						</tbody></table>
					</div>`,
				)
				.join("")}
		</div>
		<h4 class="mun-filter-rules__heading mun-filter-rules__add-heading"${groups.length ? "" : " hidden"}>and</h4>
		<button type="button" class="button mun-filter-rules__add-group">Add rule group</button>
		<template class="mun-filter-rules__rule-template">${ruleRow(null)}</template>
	</div>`;

const click = (element: Element | null | undefined) => {
	if (!element) {
		throw new Error("Element not found");
	}
	(element as HTMLElement).click();
};

const names = () =>
	Array.from(
		document.querySelectorAll<HTMLInputElement>('[data-key="property_path"]'),
	)
		.filter((input) => !input.closest("template"))
		.map((input) => `${input.name}=${input.value}`);

const headings = () =>
	Array.from(
		document.querySelectorAll(
			".mun-filter-rules__groups .mun-filter-rules__heading",
		),
	).map((heading) => heading.textContent);

describe("external content filter rules field", () => {
	beforeAll(() => {
		jest.isolateModules(() => require("./externalContentFilterRules"));
	});

	it("adds a rule after the clicked rule and renumbers the input names", () => {
		document.body.innerHTML = fieldHtml("acf[f]", [["a", "c"]]);

		click(document.querySelector(".mun-filter-rules__add-rule"));
		document.querySelectorAll<HTMLInputElement>('[data-key="property_path"]')[1].value = "b";

		expect(names()).toEqual(["acf[f][0][0][property_path]=a", "acf[f][0][1][property_path]=b", "acf[f][0][2][property_path]=c"]);
	});

	it("adds a group with one rule and an 'and' heading", () => {
		document.body.innerHTML = fieldHtml("acf[f]", []);
		const addHeading = document.querySelector<HTMLElement>(".mun-filter-rules__add-heading");
		expect(addHeading?.hidden).toBe(true);

		click(document.querySelector(".mun-filter-rules__add-group"));
		click(document.querySelector(".mun-filter-rules__add-group"));

		expect(headings()).toEqual(["Import objects if", "and"]);
		expect(names()).toEqual(["acf[f][0][0][property_path]=", "acf[f][1][0][property_path]="]);
		expect(addHeading?.hidden).toBe(false);
	});

	it("removes a rule, and removes the group when its last rule is removed", () => {
		document.body.innerHTML = fieldHtml("acf[f]", [["a", "b"], ["c"]]);

		click(document.querySelector(".mun-filter-rules__remove-rule"));
		expect(names()).toEqual(["acf[f][0][0][property_path]=b", "acf[f][1][0][property_path]=c"]);

		click(document.querySelector(".mun-filter-rules__remove-rule"));
		expect(headings()).toEqual(["Import objects if"]);
		expect(names()).toEqual(["acf[f][0][0][property_path]=c"]);

		click(document.querySelector(".mun-filter-rules__remove-rule"));
		expect(document.querySelectorAll(".mun-filter-rules__group")).toHaveLength(0);
		expect(document.querySelector<HTMLElement>(".mun-filter-rules__add-heading")?.hidden).toBe(true);
	});

	it("uses the name of each field's own hidden input, also in repeater rows added later", () => {
		document.body.innerHTML = fieldHtml("acf[f][row-0][g]", [["a"]]);
		document.body.insertAdjacentHTML("beforeend", fieldHtml("acf[f][63fa1][g]", []));

		click(document.querySelectorAll(".mun-filter-rules__add-group")[1]);

		expect(names()).toEqual(["acf[f][row-0][g][0][0][property_path]=a", "acf[f][63fa1][g][0][0][property_path]="]);
	});
});
