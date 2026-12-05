import { isPreview, websiteUrl, withoutAppArg } from "./appUrl";

describe("withoutAppArg", () => {
	it("removes ?app and keeps other arguments and the hash", () => {
		expect(withoutAppArg("https://kulturkortet.se/hem/?app=1")).toBe("https://kulturkortet.se/hem/");
		expect(withoutAppArg("https://kulturkortet.se/kalender/?s=jul&app=1#top")).toBe("https://kulturkortet.se/kalender/?s=jul#top");
	});

	it("leaves an address without ?app unchanged", () => {
		expect(withoutAppArg("https://kulturkortet.se/kalender/?s=jul")).toBe("https://kulturkortet.se/kalender/?s=jul");
	});
});

describe("websiteUrl", () => {
	it("turns app mode off for the same page", () => {
		expect(websiteUrl("https://kulturkortet.se/kalender/?s=jul")).toBe("https://kulturkortet.se/kalender/?s=jul&app=0");
		expect(websiteUrl("https://kulturkortet.se/hem/?app=1")).toBe("https://kulturkortet.se/hem/?app=0");
	});
});

describe("isPreview", () => {
	const browser = "Mozilla/5.0 (Macintosh) Safari/605.1.15";
	const app = "Mozilla/5.0 (iPhone) AppleWebKit/605.1.15 MunicipioApp/1.0";

	it("is a preview in a regular browser", () => {
		expect(isPreview(browser, "MunicipioApp", false)).toBe(true);
	});

	it("is not a preview in the app or when installed", () => {
		expect(isPreview(app, "municipioapp", false)).toBe(false);
		expect(isPreview(browser, "MunicipioApp", true)).toBe(false);
	});
});
