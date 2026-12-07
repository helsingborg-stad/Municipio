import { downloadFile } from "./downloadFile";

describe("downloadFile", () => {
	const originalCreateObjectURL = URL.createObjectURL;
	const originalRevokeObjectURL = URL.revokeObjectURL;

	beforeEach(() => {
		jest.useFakeTimers();
		URL.createObjectURL = jest.fn().mockReturnValue("blob:file-url");
		URL.revokeObjectURL = jest.fn();
	});

	afterEach(() => {
		URL.createObjectURL = originalCreateObjectURL;
		URL.revokeObjectURL = originalRevokeObjectURL;
		jest.useRealTimers();
		jest.restoreAllMocks();
	});

	it("clicks a temporary link to the file with the given name, then removes it and revokes the url", () => {
		// Arrange
		const file = new Blob(["pdf"], { type: "application/pdf" });
		const clicked: HTMLAnchorElement[] = [];
		jest.spyOn(HTMLAnchorElement.prototype, "click").mockImplementation(function (this: HTMLAnchorElement) {
			clicked.push(this);
		});

		// Act
		downloadFile(file, "transcript.pdf");

		// Assert
		expect(URL.createObjectURL).toHaveBeenCalledWith(file);
		expect(clicked).toHaveLength(1);
		expect(clicked[0].getAttribute("href")).toBe("blob:file-url");
		expect(clicked[0].download).toBe("transcript.pdf");
		expect(clicked[0].isConnected).toBe(false);
		expect(URL.revokeObjectURL).not.toHaveBeenCalled();

		jest.runAllTimers();

		expect(URL.revokeObjectURL).toHaveBeenCalledWith("blob:file-url");
	});
});
