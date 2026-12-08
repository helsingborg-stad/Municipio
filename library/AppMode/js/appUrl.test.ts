import { withoutAppArg } from "./appUrl";

describe("withoutAppArg", () => {
	it("removes ?app and keeps other arguments and the hash", () => {
		expect(withoutAppArg("https://kulturkortet.se/hem/?app=1")).toBe("https://kulturkortet.se/hem/");
		expect(withoutAppArg("https://kulturkortet.se/kalender/?s=jul&app=1#top")).toBe("https://kulturkortet.se/kalender/?s=jul#top");
	});

	it("leaves an address without ?app unchanged", () => {
		expect(withoutAppArg("https://kulturkortet.se/kalender/?s=jul")).toBe("https://kulturkortet.se/kalender/?s=jul");
	});
});
