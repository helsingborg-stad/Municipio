import { initForms } from "./index";

describe("app forms", () => {
	beforeAll(() => initForms({ pages: { exact: ["/inside/"], prefix: [] } }));
	beforeEach(() => { document.body.innerHTML = ""; });

	it("keeps app mode in GET and POST submissions to app pages", () => {
		const get = document.createElement("form");
		get.action = "/inside/";
		get.method = "get";
		document.body.appendChild(get);
		get.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
		expect(get.querySelector<HTMLInputElement>('input[name="app"]')?.value).toBe("1");

		const post = document.createElement("form");
		post.action = "/inside/?existing=1";
		post.method = "post";
		document.body.appendChild(post);
		post.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
		expect(new URL(post.action).searchParams.get("app")).toBe("1");
		expect(new URL(post.action).searchParams.get("existing")).toBe("1");
	});

	it("leaves forms outside the app unchanged", () => {
		const form = document.createElement("form");
		form.action = "https://example.org/outside/";
		document.body.appendChild(form);
		form.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
		expect(form.querySelector('input[name="app"]')).toBeNull();
		expect(form.action).toBe("https://example.org/outside/");
	});
});
