import DownloadPdf from "./downloadPdf";

describe("DownloadPdf", () => {
	const originalFetch = global.fetch;

	const createConfig = () => ({ getCommunicationUrl: jest.fn().mockReturnValue("https://comm.example") });
	const createAuthenticator = () => ({ getAccessToken: jest.fn().mockResolvedValue("token-123") });
	const createResponse = (body: unknown, ok = true) => ({
		ok,
		status: ok ? 200 : 400,
		statusText: ok ? "OK" : "Bad Request",
		blob: jest.fn().mockResolvedValue(body),
		text: jest.fn().mockResolvedValue(""),
	});

	afterEach(() => {
		global.fetch = originalFetch;
	});

	it("requests the transcript PDF with an encoded conversation id and the standard template", async () => {
		// Arrange
		const pdf = { type: "application/pdf" };
		global.fetch = jest.fn().mockResolvedValue(createResponse(pdf)) as any;
		const api = new DownloadPdf(createConfig() as any, createAuthenticator() as any);

		// Act
		const result = await api.execute("conv/1 2");

		// Assert
		expect(result).toBe(pdf);
		expect(global.fetch).toHaveBeenCalledWith(
			"https://comm.example/api/template/downloadPdf/conv%2F1%202?templatePath=BaseTemplate.html",
			{
				method: "GET",
				headers: {
					"Accept": "application/pdf",
					"Authorization": "Bearer token-123",
				},
			},
		);
	});

	it("throws when response is not ok", async () => {
		// Arrange
		global.fetch = jest.fn().mockResolvedValue(createResponse(null, false)) as any;
		const api = new DownloadPdf(createConfig() as any, createAuthenticator() as any);

		// Act
		const result = api.execute("conv-1");

		// Assert
		await expect(result).rejects.toThrow("Failed to download the conversation as PDF: 400 Bad Request");
	});
});
