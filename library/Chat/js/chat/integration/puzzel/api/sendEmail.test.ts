import SendEmail from "./sendEmail";

describe("SendEmail", () => {
	const originalFetch = global.fetch;

	const createConfig = () => ({ getCommunicationUrl: jest.fn().mockReturnValue("https://comm.example") });
	const createAuthenticator = () => ({ getAccessToken: jest.fn().mockResolvedValue("token-123") });
	const createResponse = (ok = true) => ({
		ok,
		status: ok ? 202 : 400,
		statusText: ok ? "Accepted" : "Bad Request",
		json: jest.fn(),
		text: jest.fn().mockResolvedValue(""),
	});

	afterEach(() => {
		global.fetch = originalFetch;
	});

	it("posts the conversation id, the standard template and the address to the send email endpoint", async () => {
		// Arrange
		global.fetch = jest.fn().mockResolvedValue(createResponse()) as any;
		const api = new SendEmail(createConfig() as any, createAuthenticator() as any);

		// Act
		await api.execute("conv-1", "visitor@example.com");

		// Assert
		const [url, options] = (global.fetch as jest.Mock).mock.calls[0];
		expect(url).toBe("https://comm.example/api/template/sendEmail");
		expect(options.method).toBe("POST");
		expect(options.headers).toEqual({
			"Content-Type": "application/json",
			"Authorization": "Bearer token-123",
		});
		expect(JSON.parse(options.body)).toEqual({
			id: "conv-1",
			templatePath: "BaseTemplate.html",
			custom: false,
			to: "visitor@example.com",
		});
	});

	it("throws when response is not ok", async () => {
		// Arrange
		global.fetch = jest.fn().mockResolvedValue(createResponse(false)) as any;
		const api = new SendEmail(createConfig() as any, createAuthenticator() as any);

		// Act
		const result = api.execute("conv-1", "not-an-email");

		// Assert
		await expect(result).rejects.toThrow("Failed to email the conversation: 400 Bad Request");
	});
});
