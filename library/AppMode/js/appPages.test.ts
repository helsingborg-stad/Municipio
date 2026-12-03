import { isInApp } from "./appPages";

const current = { host: "kulturkortet.se" };
const pages = { exact: ["/hem/", "/"], prefix: ["/kalender/", "/mitt-kort/"] };
const url = (path: string, host = "kulturkortet.se") => new URL(`https://${host}${path}`);

describe("isInApp", () => {
	it("keeps all links on the site in the app when there is no page list", () => {
		expect(isInApp(url("/vad-som-helst/"), current, null)).toBe(true);
	});

	it("opens links to other sites outside the app", () => {
		expect(isInApp(url("/", "helsingborg.entryevent.se"), current, null)).toBe(false);
	});

	it("keeps tabs, their sub pages and exact pages in the app", () => {
		expect(isInApp(url("/kalender/jul-pa-fredriksdal/"), current, pages)).toBe(true);
		expect(isInApp(url("/mitt-kort"), current, pages)).toBe(true);
		expect(isInApp(url("/hem/"), current, pages)).toBe(true);
	});

	it("opens other pages on the site outside the app", () => {
		expect(isInApp(url("/om-kulturkortet/"), current, pages)).toBe(false);
		expect(isInApp(url("/hem/undersida/"), current, pages)).toBe(false);
	});
});
