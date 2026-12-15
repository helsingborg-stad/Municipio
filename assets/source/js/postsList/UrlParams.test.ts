import UrlParams from "./UrlParams";

describe("UrlParams.update", () => {
	beforeEach(() => {
		history.replaceState(null, "", "/");
	});

	it("sets the given params and leaves out empty values", () => {
		new UrlParams().update({ archive_search: "park", archive_page: "" });

		expect(window.location.search).toBe("?archive_search=park");
	});

	it("adds array values once per item", () => {
		new UrlParams().update({ "archive_category[]": ["a", "", "b"] });

		expect(new URLSearchParams(window.location.search).getAll("archive_category[]")).toEqual(["a", "b"]);
	});

	it("removes every param that is not given, also when they follow each other", () => {
		history.replaceState(null, "", "/?a=1&b=2&archive_search=park");

		new UrlParams().update({ archive_search: "park" });

		expect(window.location.search).toBe("?archive_search=park");
	});

	it("dispatches a pushstate event", () => {
		const listener = jest.fn();
		window.addEventListener("pushstate", listener);

		new UrlParams().update({ archive_search: "park" });

		window.removeEventListener("pushstate", listener);
		expect(listener).toHaveBeenCalledTimes(1);
	});
});
