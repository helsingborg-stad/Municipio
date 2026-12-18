/**
 * Behaviour of the external content filter rules ACF field (FilterRulesField.php).
 *
 * Rules within a group are combined with "or" and groups with "and". The markup is
 * rendered by PHP; this script adds and removes rule rows and groups, renumbers the
 * input names and updates the group headings. Names are derived from the hidden input
 * of the field, so the script also works in repeater rows that ACF adds later.
 */

export {};

const root = ".mun-filter-rules";

function groupsOf(field: HTMLElement): HTMLElement[] {
	return Array.from(
		field.querySelectorAll<HTMLElement>(
			":scope > .mun-filter-rules__groups > .mun-filter-rules__group",
		),
	);
}

function newRule(field: HTMLElement): HTMLTableRowElement {
	const template = field.querySelector<HTMLTemplateElement>(
		":scope > .mun-filter-rules__rule-template",
	);
	const row = template?.content.querySelector("tr")?.cloneNode(true);
	if (!(row instanceof HTMLTableRowElement)) {
		throw new Error("The filter rules field has no rule template.");
	}
	return row;
}

function newGroup(field: HTMLElement): HTMLElement {
	const group = document.createElement("div");
	group.className = "mun-filter-rules__group";
	const heading = document.createElement("h4");
	heading.className = "mun-filter-rules__heading";
	const table = document.createElement("table");
	table.className = "mun-filter-rules__rules";
	const body = document.createElement("tbody");
	body.append(newRule(field));
	table.append(body);
	group.append(heading, table);
	return group;
}

/**
 * Renumbers the input names and updates the headings after a change.
 */
export function refresh(field: HTMLElement): void {
	const name = field.querySelector<HTMLInputElement>(
		':scope > input[type="hidden"]',
	)?.name;
	const groups = groupsOf(field);

	groups.forEach((group, groupIndex) => {
		const heading = group.querySelector(":scope > .mun-filter-rules__heading");
		if (heading) {
			heading.textContent =
				(groupIndex === 0
					? field.dataset.firstHeading
					: field.dataset.andHeading) ?? "";
		}
		group
			.querySelectorAll<HTMLTableRowElement>(".mun-filter-rules__rule")
			.forEach((row, ruleIndex) => {
				row
					.querySelectorAll<HTMLInputElement | HTMLSelectElement>("[data-key]")
					.forEach((input) => {
						if (name) {
							input.name = `${name}[${groupIndex}][${ruleIndex}][${input.dataset.key}]`;
						}
					});
			});
	});

	const addHeading = field.querySelector<HTMLElement>(
		":scope > .mun-filter-rules__add-heading",
	);
	if (addHeading) {
		addHeading.hidden = groups.length === 0;
	}

	field
		.querySelector(':scope > input[type="hidden"]')
		?.dispatchEvent(new Event("change", { bubbles: true }));
}

function onClick(event: MouseEvent): void {
	const target = event.target instanceof Element ? event.target : null;
	const button = target?.closest<HTMLButtonElement>(
		".mun-filter-rules__add-group, .mun-filter-rules__add-rule, .mun-filter-rules__remove-rule",
	);
	const field = button?.closest<HTMLElement>(root);
	if (!button || !field) {
		return;
	}
	event.preventDefault();

	if (button.classList.contains("mun-filter-rules__add-group")) {
		const group = newGroup(field);
		field.querySelector(":scope > .mun-filter-rules__groups")?.append(group);
		refresh(field);
		group.querySelector<HTMLInputElement>("input")?.focus();
		return;
	}

	const row = button.closest<HTMLTableRowElement>(".mun-filter-rules__rule");
	if (!row) {
		return;
	}

	if (button.classList.contains("mun-filter-rules__add-rule")) {
		const rule = newRule(field);
		row.after(rule);
		refresh(field);
		rule.querySelector<HTMLInputElement>("input")?.focus();
		return;
	}

	// Removing the last rule of a group removes the group, like the ACF location rules.
	const group = row.closest(".mun-filter-rules__group");
	if (group && group.querySelectorAll(".mun-filter-rules__rule").length === 1) {
		group.remove();
	} else {
		row.remove();
	}
	refresh(field);
}

document.addEventListener("click", onClick);
