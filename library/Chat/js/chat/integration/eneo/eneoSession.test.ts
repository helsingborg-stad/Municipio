import { EneoSession } from "./eneoSession";

const SESSION_ID_KEY = "municipio:chat:global-chat:sessions";

type EneoSessionPrivateApi = {
	postMessage(message: string): Promise<Response>;
	handleSseEvent(
		eventType: string,
		payload: string,
		accumulatedText: string,
	): { eventType: string; accumulatedText: string; event: ChatEvent | null };
};

describe("EneoSession", () => {
	beforeEach(() => {
		window.localStorage.clear();
		jest.restoreAllMocks();
		Reflect.deleteProperty(globalThis, "wpApiSettings");
	});

	it("sends the current REST nonce and login cookies with chat requests", async () => {
		Object.defineProperty(globalThis, "wpApiSettings", {
			configurable: true,
			value: { root: "https://example.com/wp-json/", nonce: "old-nonce" },
		});
		const fetchMock = jest.fn().mockResolvedValue({} as Response);
		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: fetchMock as unknown as typeof fetch,
		});

		wpApiSettings.nonce = "current-nonce";
		await (session as unknown as EneoSessionPrivateApi).postMessage("Hello");

		const [, requestInit] = fetchMock.mock.calls[0] as [string, RequestInit];
		expect(requestInit.credentials).toBe("same-origin");
		expect(requestInit.headers).toEqual({
			"Content-Type": "application/json",
			"X-WP-Nonce": "current-nonce",
		});
	});

	describe("invalid nonce recovery", () => {
		const fakeResponse = (status: number, body: string, headers: Record<string, string> = {}) => {
			const response = {
				status,
				ok: status >= 200 && status < 300,
				headers: { get: (name: string) => headers[name] ?? null },
				json: async () => JSON.parse(body),
				text: async () => body,
				clone: () => response,
			};
			return response as unknown as Response;
		};
		const invalidNonceResponse = () =>
			fakeResponse(
				403,
				JSON.stringify({ code: "rest_cookie_invalid_nonce", message: "Cookie check failed" }),
			);
		const okResponse = (nonce?: string) =>
			fakeResponse(200, "", nonce ? { "X-WP-Nonce": nonce } : {});
		const sentNonce = (fetchMock: jest.Mock, call: number) =>
			((fetchMock.mock.calls[call][1] as RequestInit).headers as Record<string, string>)[
				"X-WP-Nonce"
			];

		const createSession = (fetchMock: jest.Mock) =>
			new EneoSession({
				apiRoot: "https://example.com/wp-json/",
				assistantName: "Ava",
				fetchImpl: fetchMock as unknown as typeof fetch,
			}) as unknown as EneoSessionPrivateApi;

		it("retries with a refreshed nonce when WordPress rejects the current one", async () => {
			const refreshNonce = jest.fn().mockImplementation(async () => {
				wpApiSettings.nonce = "fresh-nonce";
				return "fresh-nonce";
			});
			Object.defineProperty(globalThis, "wpApiSettings", {
				configurable: true,
				value: { root: "https://example.com/wp-json/", nonce: "stale-nonce", refreshNonce },
			});
			const fetchMock = jest
				.fn()
				.mockResolvedValueOnce(invalidNonceResponse())
				.mockResolvedValueOnce(okResponse());

			const response = await createSession(fetchMock).postMessage("Hello");

			expect(response.status).toBe(200);
			expect(refreshNonce).toHaveBeenCalledTimes(1);
			expect(sentNonce(fetchMock, 0)).toBe("stale-nonce");
			expect(sentNonce(fetchMock, 1)).toBe("fresh-nonce");
		});

		it("retries as guest and stops sending the stale nonce when no fresh nonce can be obtained", async () => {
			const refreshNonce = jest.fn().mockResolvedValue("stale-nonce");
			Object.defineProperty(globalThis, "wpApiSettings", {
				configurable: true,
				value: { root: "https://example.com/wp-json/", nonce: "stale-nonce", refreshNonce },
			});
			const fetchMock = jest
				.fn()
				.mockResolvedValueOnce(invalidNonceResponse())
				.mockResolvedValueOnce(okResponse())
				.mockResolvedValueOnce(okResponse());
			const session = createSession(fetchMock);

			await session.postMessage("Hello");
			await session.postMessage("Again");

			expect(fetchMock).toHaveBeenCalledTimes(3);
			expect(sentNonce(fetchMock, 0)).toBe("stale-nonce");
			expect(sentNonce(fetchMock, 1)).toBeUndefined();
			expect(sentNonce(fetchMock, 2)).toBeUndefined();
		});

		it("does not retry on other 403 errors", async () => {
			Object.defineProperty(globalThis, "wpApiSettings", {
				configurable: true,
				value: { root: "https://example.com/wp-json/", nonce: "nonce" },
			});
			const fetchMock = jest.fn().mockResolvedValue(
				fakeResponse(403, JSON.stringify({ code: "chat_assistant_forbidden" })),
			);

			await createSession(fetchMock).postMessage("Hello");

			expect(fetchMock).toHaveBeenCalledTimes(1);
		});

		it("stores the refreshed nonce WordPress returns in the X-WP-Nonce header", async () => {
			Object.defineProperty(globalThis, "wpApiSettings", {
				configurable: true,
				value: { root: "https://example.com/wp-json/", nonce: "old-nonce" },
			});
			const fetchMock = jest.fn().mockResolvedValue(okResponse("new-nonce"));

			await createSession(fetchMock).postMessage("Hello");

			expect(wpApiSettings.nonce).toBe("new-nonce");
		});
	});

	it("keeps guest requests without a REST nonce", async () => {
		const fetchMock = jest.fn().mockResolvedValue({} as Response);
		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: fetchMock as unknown as typeof fetch,
		});

		await (session as unknown as EneoSessionPrivateApi).postMessage("Hello");

		const [, requestInit] = fetchMock.mock.calls[0] as [string, RequestInit];
		expect(requestInit.headers).toEqual({ "Content-Type": "application/json" });
	});

	it("uses persisted session id when session persistence is enabled", async () => {
		window.localStorage.setItem(
			SESSION_ID_KEY,
			JSON.stringify({ Ava: { sessionId: "persisted-session" } }),
		);
		const fetchMock = jest.fn().mockResolvedValue({} as Response);
		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: fetchMock as unknown as typeof fetch,
			persistSession: true,
		});
		const privateSession = session as unknown as EneoSessionPrivateApi;

		await privateSession.postMessage("Hello");

		const [, requestInit] = fetchMock.mock.calls[0] as [string, RequestInit];
		const body = JSON.parse(String(requestInit.body));
		expect(body.session_id).toBe("persisted-session");
	});

	it("does not use persisted session id when session persistence is disabled", async () => {
		window.localStorage.setItem(
			SESSION_ID_KEY,
			JSON.stringify({ Ava: { sessionId: "persisted-session" } }),
		);
		const fetchMock = jest.fn().mockResolvedValue({} as Response);
		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: fetchMock as unknown as typeof fetch,
			persistSession: false,
		});
		const privateSession = session as unknown as EneoSessionPrivateApi;

		await privateSession.postMessage("Hello");

		const [, requestInit] = fetchMock.mock.calls[0] as [string, RequestInit];
		const body = JSON.parse(String(requestInit.body));
		expect(body.session_id).toBeNull();
	});

	it("does not persist session id to localStorage when session persistence is disabled", () => {
		const fetchMock = jest.fn().mockResolvedValue({} as Response);
		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: fetchMock as unknown as typeof fetch,
			persistSession: false,
		});
		const privateSession = session as unknown as EneoSessionPrivateApi;

		privateSession.handleSseEvent(
			"first_chunk",
			JSON.stringify({ session_id: "new-session" }),
			"",
		);

		expect(window.localStorage.getItem(SESSION_ID_KEY)).toBeNull();
	});

	it("starts with no sessions instead of throwing when stored sessions are corrupted", () => {
		window.localStorage.setItem(SESSION_ID_KEY, "{not json");

		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: jest.fn() as unknown as typeof fetch,
			persistSession: true,
		});
		const privateSession = session as unknown as EneoSessionPrivateApi;

		privateSession.handleSseEvent(
			"first_chunk",
			JSON.stringify({ session_id: "new-session" }),
			"",
		);

		expect(JSON.parse(window.localStorage.getItem(SESSION_ID_KEY) as string)).toEqual({
			Ava: { sessionId: "new-session" },
		});
	});

	it("persists session id to localStorage when session persistence is enabled", () => {
		const fetchMock = jest.fn().mockResolvedValue({} as Response);
		const session = new EneoSession({
			apiRoot: "https://example.com/wp-json/",
			assistantName: "Ava",
			fetchImpl: fetchMock as unknown as typeof fetch,
			persistSession: true,
		});
		const privateSession = session as unknown as EneoSessionPrivateApi;

		privateSession.handleSseEvent(
			"first_chunk",
			JSON.stringify({ session_id: "new-session" }),
			"",
		);

		const savedSessions = JSON.parse(
			window.localStorage.getItem(SESSION_ID_KEY) || "{}",
		) as Record<string, { sessionId: string }>;
		expect(savedSessions.Ava.sessionId).toBe("new-session");
	});
});