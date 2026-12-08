import { appModeUrl, isMobileDevice } from "./install";

describe("isMobileDevice", () => {
	it("is true for phones and tablets, including an iPad that reports itself as a Mac with touch", () => {
		expect(isMobileDevice("Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)", "iPhone", 5)).toBe(true);
		expect(isMobileDevice("Mozilla/5.0 (Linux; Android 15) Mobile", "Linux armv8l", 5)).toBe(true);
		expect(isMobileDevice("Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)", "MacIntel", 5)).toBe(true);
	});

	it("is false for a computer", () => {
		expect(isMobileDevice("Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)", "MacIntel", 0)).toBe(false);
		expect(isMobileDevice("Mozilla/5.0 (Windows NT 10.0; Win64; x64)", "Win32", 0)).toBe(false);
	});
});

describe("appModeUrl", () => {
	it("turns app mode on for the same page, also from ?app=0", () => {
		expect(appModeUrl("https://kulturkortet.se/kalender/?s=jul#top")).toBe("https://kulturkortet.se/kalender/?s=jul&app=1#top");
		expect(appModeUrl("https://kulturkortet.se/hem/?app=0")).toBe("https://kulturkortet.se/hem/?app=1");
	});
});
