const byText = (text) =>
	[...document.querySelectorAll("button")].find(
		(node) => node.textContent === text,
	);
const click = (text) => byText(text).click();

function chooseEmptyArea() {
	expect(document.getElementById("sidebar-slider-area")).toBeNull();
	expect(
		document.querySelectorAll(".modularity-frontend-editor-bar"),
	).toHaveLength(0);
	click("Module areas");
	document.querySelector('[data-area="slider-area"]').click();
	expect(
		document
			.querySelector(".modularity-frontend-editor-panel")
			.getAttribute("aria-label"),
	).toBe("Hero");
}

beforeEach(() => {
	jest.resetModules();
	HTMLElement.prototype.scrollIntoView = jest.fn();
	document.body.innerHTML =
		'<div><main id="main-content" class="o-layout-grid"><article class="o-layout-grid--col-span-12@md"><div id="sidebar-main"></div></article></main></div>';
	document
		.getElementById("sidebar-main")
		.insertAdjacentHTML(
			"beforeend",
			'<article><div class="modularity-edit-module"><a href="https://example.org/wp-admin/post.php?post=42" data-module-name="Text" data-module-label="Text (2)">Edit module</a></div></article>',
		);
	window.wp = { i18n: { __: (text) => text } };
	window.modularityFrontend = {
		page: "5220",
		action: "modularity_frontend",
		admin: "https://example.org/wp-admin/",
		version: "v1",
		types: {
			text: { label: "Text", create: true, exclude: [] },
			gallery: { label: "Gallery", create: true, exclude: ["slider-area"] },
		},
		widths: { "grid-md-6": "50%" },
		areas: {
			"right-sidebar": { name: "Right", items: [] },
			"left-sidebar": { name: "Left", items: [] },
			"slider-area": { name: "Hero", nonce: "top-key", items: [] },
			main: {
				name: "Main",
				nonce: "main-key",
				items: [
					{ id: 42, title: "Shared", type: "text", hidden: true, edit: true },
					{ id: 42, title: "Shared", type: "text", hidden: false, edit: true },
				],
			},
		},
	};
	HTMLElement.prototype.showPopover = function () {
		this.dataset.open = "true";
	};
	HTMLElement.prototype.hidePopover = function () {
		delete this.dataset.open;
	};
	const matches = Element.prototype.matches;
	jest
		.spyOn(Element.prototype, "matches")
		.mockImplementation(function (selector) {
			return selector === ":popover-open"
				? !!this.dataset.open
				: matches.call(this, selector);
		});
	window.fetch = jest
		.fn()
		.mockResolvedValue({
			json: async () => ({ success: false, data: "Reload" }),
		});
	require("./frontend-editor");
});

afterEach(() => jest.restoreAllMocks());

test("only template areas appear, including empty slots without wrappers", () => {
	jest.resetModules();
	document.body.innerHTML = `
		<main id="main-content"><div id="sidebar-main"></div></main>
		<template id="modularity-frontend-editor-areas">
			slider-area
			main
			disabled-area
		</template>`;
	require("./frontend-editor");
	click("Module areas");
	expect(document.querySelector('[data-area="slider-area"]')).toBeTruthy();
	expect(document.querySelector('[data-area="main"]')).toBeTruthy();
	expect(document.querySelector('[data-area="left-sidebar"]')).toBeNull();
	expect(document.querySelector('[data-area="disabled-area"]')).toBeNull();
});

test("empty areas allow compatible types and create placements only on save", async () => {
	chooseEmptyArea();
	document
		.querySelector('.modularity-frontend-editor-head [aria-label="Add module"]')
		.click();
	expect(byText("Gallery")).toBeUndefined();
	const modalContainer = document.createElement("dialog");
	modalContainer.innerHTML =
		'<div class="modularity-modal-header"><strong>Title</strong><button class="modularity-modal-close"></button></div>';
	document.body.append(modalContainer);
	const open = jest.fn();
	window.Modularity = {
		Editor: { Thickbox: {} },
		Prompt: { Modal: { open, modalContainer } },
	};
	click("Text");
	expect(open).toHaveBeenCalledWith(
		expect.stringContaining("post-new.php?"),
		"Text",
		expect.any(Function),
	);
	expect(fetch).not.toHaveBeenCalled();
	expect(
		modalContainer.querySelector(".modularity-modal-header").lastElementChild
			.className,
	).toBe("modularity-modal-close");
	const publish = open.mock.calls[0][2];
	publish(78);
	publish(78);
	expect(fetch).toHaveBeenCalledTimes(1);
	expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({
		area: "slider-area",
		nonce: "top-key",
		op: "add",
		value: "78",
	});
	await new Promise((resolve) => setTimeout(resolve, 0));
	expect(modalContainer.querySelector("[role=status]").textContent).toBe(
		"Reload",
	);

	const close = jest.fn();
	window.Modularity.Prompt.Modal.close = close;
	fetch.mockResolvedValueOnce({ json: async () => ({ success: true }) });
	// jsdom reports an unsupported navigation when the editor reloads the page.
	const errors = jest.spyOn(console, "error").mockImplementation(() => {});
	publish(78);
	expect(close).not.toHaveBeenCalled();
	await new Promise((resolve) => setTimeout(resolve, 0));
	expect(close).toHaveBeenCalledTimes(1);
	expect(sessionStorage.getItem("modularity-frontend-editor-5220")).toBe(
		"slider-area",
	);
	sessionStorage.clear();
	errors.mockRestore();
});

test("visibility changes apply only to the selected placement and report conflicts", async () => {
	document
		.querySelector('.modularity-frontend-editor-inline [aria-label="More"]')
		.click();
	document
		.querySelector(
			'.modularity-frontend-editor-item [aria-label="Hide module"]',
		)
		.click();
	expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({
		area: "main",
		index: "1",
		version: "v1",
		op: "visibility",
	});
	await new Promise((resolve) => setTimeout(resolve, 0));
	expect(document.querySelector("[role=status]").textContent).toBe("Reload");
});

test("moving an item sends authorization for both areas", () => {
	document
		.querySelector('.modularity-frontend-editor-inline [aria-label="More"]')
		.click();
	document.querySelector('button[aria-label="Move to area"]').click();
	const target = document.querySelector('select[aria-label="Move to area"]');
	target.value = "slider-area";
	target.onchange();
	expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({
		op: "move",
		value: "slider-area",
		nonce: "main-key",
		targetNonce: "top-key",
	});
});

test("import links an existing module without opening a new editor", async () => {
	fetch.mockResolvedValueOnce({
		json: async () => ({
			success: true,
			data: { items: [{ id: 44, title: "Existing", type: "text" }], pages: 1 },
		}),
	});
	chooseEmptyArea();
	document
		.querySelector(
			'.modularity-frontend-editor-head [aria-label="Import module"]',
		)
		.click();
	await new Promise((resolve) => setTimeout(resolve, 0));
	document.querySelector(".modularity-frontend-editor-list button").click();
	expect(Object.fromEntries(fetch.mock.calls[1][1].body)).toMatchObject({
		area: "slider-area",
		op: "add",
		value: "44",
	});
});

test("the existing edit link becomes an inline toolbar for its module and area", () => {
	const open = jest.fn();
	window.Modularity = { Editor: { Thickbox: {} }, Prompt: { Modal: { open } } };
	expect(document.querySelector(".modularity-edit-module")).toBeNull();
	document
		.querySelector(
			'.modularity-frontend-editor-inline [aria-label="Edit Text (2)"]',
		)
		.click();
	expect(open).toHaveBeenCalledWith(
		"https://example.org/wp-admin/post.php?post=42",
		"Text",
		undefined,
		document.querySelector("#sidebar-main > article"),
	);
	expect(window.Modularity.Editor.Thickbox.postAction).toBe(
		"edit-inline-not-saved",
	);
	document
		.querySelector('.modularity-frontend-editor-inline [aria-label="More"]')
		.click();
	expect(
		document
			.querySelector(".modularity-frontend-editor-panel")
			.getAttribute("aria-label"),
	).toBe("Main");
	expect(byText("Shared")).toBeDefined();
});

test("the picker reveals only the selected area and restores the grid on dismissal", () => {
	const column = document.querySelector("main > article");
	const panel = document.querySelector(".modularity-frontend-editor-panel");
	expect(
		document.querySelector(".modularity-frontend-editor-placeholder"),
	).toBeNull();
	chooseEmptyArea();
	expect(
		document.querySelector(".modularity-frontend-editor-placeholder")
			.textContent,
	).toBe("Hero");
	click("Module areas");
	document.querySelector('[data-area="left-sidebar"]').click();
	expect(
		document.querySelectorAll(".modularity-frontend-editor-placeholder"),
	).toHaveLength(1);
	expect(column.previousElementSibling.textContent).toBe("Left");
	expect(column.classList.contains("o-layout-grid--col-span-8@md")).toBe(true);
	document
		.querySelector('.modularity-frontend-editor-head [aria-label="Add module"]')
		.click();
	expect(
		document.querySelector(".modularity-frontend-editor-placeholder"),
	).toBeTruthy();
	panel.hidePopover();
	panel.dispatchEvent(new Event("toggle"));
	expect(
		document.querySelector(".modularity-frontend-editor-placeholder"),
	).toBeNull();
	expect(column.classList.contains("o-layout-grid--col-span-12@md")).toBe(true);
});

test("the right sidebar follows the content at both desktop flex breakpoints", () => {
	const main = document.querySelector("main");
	main.classList.remove("o-layout-grid");
	main.innerHTML =
		'<div class="o-grid"><div class="u-flex-direction--column o-order-2@lg o-order-2@xl"></div></div>';
	click("Module areas");
	document.querySelector('[data-area="right-sidebar"]').click();
	const right = main.querySelector(
		".u-flex-direction--column",
	).nextElementSibling;
	expect(right.textContent).toBe("Right");
	expect([...right.classList]).toEqual(
		expect.arrayContaining(["o-order-3@lg", "o-order-3@xl"]),
	);
});

test("the map follows the page and distinguishes empty areas from existing modules", () => {
	const title = document.createElement("h1");
	title.textContent = "Current page";
	document.querySelector("main > article").prepend(title);
	click("Module areas");
	const map = document.querySelector(".modularity-frontend-editor-map");
	expect(
		map.querySelector(".modularity-frontend-editor-map-page").textContent,
	).toBe("Current page");
	expect(
		map.querySelector(".modularity-frontend-editor-map-side button").dataset
			.area,
	).toBe("left-sidebar");
	expect(
		map.querySelector(
			".modularity-frontend-editor-map-stack .modularity-frontend-editor-map-empty",
		).dataset.area,
	).toBe("slider-area");
	expect(
		map.querySelector(".modularity-frontend-editor-map-center button span")
			.textContent,
	).toBe("2");
	expect(
		document.querySelector(".modularity-frontend-editor-placeholder"),
	).toBeNull();
	title.textContent = "Updated";
	map.hidePopover();
	click("Module areas");
	expect(
		map.querySelector(".modularity-frontend-editor-map-page").textContent,
	).toBe("Updated");
});

test("widget switches expose saved state and restore it if saving fails", async () => {
	window.modularityFrontend.areas.main.before = true;
	document
		.querySelector('.modularity-frontend-editor-inline [aria-label="More"]')
		.click();
	const trigger = document.querySelector(
		'.modularity-frontend-editor-head [aria-label="Area settings"]',
	);
	const options = document.getElementById(
		trigger.getAttribute("aria-controls"),
	);
	expect(options.hidden).toBe(true);
	trigger.click();
	expect(options.hidden).toBe(false);
	expect(trigger.getAttribute("aria-expanded")).toBe("true");
	expect(
		options.previousElementSibling.classList.contains(
			"modularity-frontend-editor-head",
		),
	).toBe(true);
	trigger.click();
	expect(options.hidden).toBe(true);
	expect(fetch).not.toHaveBeenCalled();
	trigger.click();
	const switches = document.querySelectorAll(
		".modularity-frontend-editor-options [role=switch]",
	);
	expect(switches[0].getAttribute("aria-checked")).toBe("true");
	expect(switches[1].getAttribute("aria-checked")).toBe("false");
	switches[1].click();
	expect(switches[1].getAttribute("aria-checked")).toBe("true");
	expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toMatchObject({
		op: "widgets",
		value: "hide_widgets",
		area: "main",
	});
	await new Promise((resolve) => setTimeout(resolve, 0));
	expect(switches[1].getAttribute("aria-checked")).toBe("false");
});

test("one inline icon toolbar exposes tooltips and opens creation in its own area", () => {
	const tools = [
		...document.querySelectorAll(".modularity-frontend-editor-inline button"),
	];
	expect(tools.map((node) => node.getAttribute("aria-label"))).toEqual([
		"Edit Text (2)",
		"Add module",
		"More",
	]);
	for (const node of tools) {
		expect(node.textContent).toBe("");
		node.onmouseenter();
		expect(document.querySelector("[role=tooltip]").textContent).toBe(
			node.getAttribute("aria-label"),
		);
		node.onmouseleave();
	}
	tools[1].click();
	expect(
		document
			.querySelector(".modularity-frontend-editor-panel")
			.getAttribute("aria-label"),
	).toBe("Main");
	expect(byText("Text")).toBeDefined();
});

test("module toolbar shows one inline setting at a time without saving on open", () => {
	document
		.querySelector('.modularity-frontend-editor-inline [aria-label="More"]')
		.click();
	const [first, second] = document.querySelectorAll(
		".modularity-frontend-editor-item",
	);
	const width = first.querySelector('button[aria-label="Width"]');
	width.onmouseenter();
	expect(document.querySelector("[role=tooltip]").textContent).toBe("Width");
	width.click();
	expect(width.getAttribute("aria-expanded")).toBe("true");
	expect(document.activeElement).toBe(first.querySelector("select"));
	const move = second.querySelector('button[aria-label="Move to area"]');
	move.click();
	expect(
		first.querySelector(".modularity-frontend-editor-setting").hidden,
	).toBe(true);
	expect(width.getAttribute("aria-expanded")).toBe("false");
	expect(
		second.querySelector(".modularity-frontend-editor-setting").hidden,
	).toBe(false);
	move.click();
	expect(
		second.querySelector(".modularity-frontend-editor-setting").hidden,
	).toBe(true);
	expect(fetch).not.toHaveBeenCalled();
});

test("module picker keeps decorative SVGs and fallback icons when filtering", () => {
	const svg = "data:image/svg+xml;base64,PHN2Zy8+";
	window.modularityFrontend.types.text.icon = svg;
	document
		.querySelector(
			'.modularity-frontend-editor-inline [aria-label="Add module"]',
		)
		.click();
	expect(
		byText("Gallery").querySelector(".dashicons-block-default"),
	).toBeTruthy();
	const search = document.querySelector(
		".modularity-frontend-editor-panel input[type=search]",
	);
	search.value = "tex";
	search.oninput();
	expect(byText("Gallery")).toBeUndefined();
	const icon = byText("Text").querySelector(
		".modularity-frontend-editor-type-icon",
	);
	expect(icon.style.maskImage).toContain(svg);
	expect(icon.getAttribute("aria-hidden")).toBe("true");
});
