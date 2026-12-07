import { SESSION_ID_KEY } from "../../enums";
import { readJsonObject, writeJsonObject } from "../../helper/jsonStorage";

const SSE_CONTENT_TYPE = "text/event-stream";
const CHAT_API_ENDPOINT = "municipio/v1/chat";
const INVALID_NONCE_ERROR_CODE = "rest_cookie_invalid_nonce";

interface AssistantSession {
	sessionId: string;
}

export class EneoSession {
	private static readonly SESSION_ID_KEY = SESSION_ID_KEY.GLOBAL_CHAT_SESSIONS;

	private readonly fetchFn: typeof fetch;
	private sessions: Record<string, AssistantSession> = {};
	private rejectedNonce: string | null = null;

	constructor(private readonly config: ChatSessionConfig) {
		this.fetchFn = config.fetchImpl ?? fetch.bind(globalThis);

		if (this.shouldPersistSessions()) {
			this.sessions = readJsonObject<Record<string, AssistantSession>>(EneoSession.SESSION_ID_KEY);
		}
	}

	public clearSessionForAssistant(assistantId: string): void {
		delete this.sessions[assistantId];
		if (this.shouldPersistSessions()) {
			writeJsonObject(EneoSession.SESSION_ID_KEY, this.sessions);
		}
	}

	public async *ask(message: string): AsyncGenerator<ChatEvent> {
		const trimmedMessage = message.trim();
		if (trimmedMessage.length === 0) return;

		const response = await this.postMessage(trimmedMessage);
		await this.assertSseResponse(response);
		yield* this.consumeSseStream(response);
	}

	private async postMessage(message: string): Promise<Response> {
		const { assistantName } = this.config;
		const body = JSON.stringify({
			message,
			session_id: this.sessions[assistantName ?? ""]?.sessionId ?? null,
			assistant_name: assistantName,
		});

		let response = await this.sendChatRequest(body, this.getUsableNonce());

		if (await this.isInvalidNonceResponse(response)) {
			response = await this.sendChatRequest(body, await this.recoverNonce());
		}

		this.storeRefreshedNonce(response);
		return response;
	}

	private sendChatRequest(body: string, nonce: string | null): Promise<Response> {
		const headers: Record<string, string> = { "Content-Type": "application/json" };
		if (nonce) {
			headers["X-WP-Nonce"] = nonce;
		}

		return this.fetchFn(`${this.config.apiRoot}${CHAT_API_ENDPOINT}`, {
			method: "POST",
			credentials: "same-origin",
			headers,
			body,
		});
	}

	/**
	 * Returns the current REST nonce, unless WordPress has already rejected it
	 * for this login state.
	 */
	private getUsableNonce(): string | null {
		if (typeof wpApiSettings === "undefined" || !wpApiSettings.nonce) return null;
		return wpApiSettings.nonce === this.rejectedNonce ? null : wpApiSettings.nonce;
	}

	/**
	 * WordPress answers 403 "rest_cookie_invalid_nonce" when the nonce no longer
	 * matches the login cookie (expired/logged out session, or a stale page).
	 */
	private async isInvalidNonceResponse(response: Response): Promise<boolean> {
		if (response?.status !== 403) return false;

		try {
			const parsed = (await response.clone().json()) as { code?: unknown };
			return parsed?.code === INVALID_NONCE_ERROR_CODE;
		} catch {
			return false;
		}
	}

	/**
	 * Tries to fetch a fresh nonce. If none can be obtained, the login cookie is
	 * no longer valid, so the stale nonce is dropped and the request is made as a guest.
	 */
	private async recoverNonce(): Promise<string | null> {
		const staleNonce = typeof wpApiSettings !== "undefined" ? wpApiSettings.nonce ?? null : null;
		this.rejectedNonce = staleNonce;

		let refreshedNonce: string | null = null;
		try {
			refreshedNonce = (await wpApiSettings?.refreshNonce?.()) ?? null;
		} catch {
			refreshedNonce = null;
		}

		if (refreshedNonce && refreshedNonce !== staleNonce) {
			this.rejectedNonce = null;
			return refreshedNonce;
		}

		return null;
	}

	/**
	 * WordPress sends a refreshed nonce in the X-WP-Nonce header on every
	 * request authenticated with a valid cookie + nonce.
	 */
	private storeRefreshedNonce(response: Response): void {
		const refreshedNonce = response?.headers?.get?.("X-WP-Nonce");
		if (!refreshedNonce || typeof wpApiSettings === "undefined") return;

		if (typeof wpApiSettings.refreshNonce === "function") {
			void wpApiSettings.refreshNonce(refreshedNonce);
		} else {
			wpApiSettings.nonce = refreshedNonce;
		}
		this.rejectedNonce = null;
	}

	private async assertSseResponse(response: Response): Promise<void> {
		const contentType = response.headers.get("Content-Type") ?? "";
		if (response.ok && contentType.includes(SSE_CONTENT_TYPE)) return;
		const body = await response.text();
		throw new Error(this.parseErrorMessage(body));
	}

	private async *consumeSseStream(
		response: Response,
	): AsyncGenerator<ChatEvent> {
		if (!response.body) throw new Error("Response has no body");

		const reader = response.body.getReader();
		const decoder = new TextDecoder("utf-8");
		let buffer = "";
		let eventType = "";
		let accumulatedText = "";

		while (true) {
			const { done, value } = await reader.read();
			if (done) break;

			buffer += decoder.decode(value, { stream: true });
			const lines = buffer.split("\n");
			buffer = lines.pop() ?? "";

			for (const line of lines) {
				const result = this.processSseLine(line, eventType, accumulatedText);
				eventType = result.eventType;
				accumulatedText = result.accumulatedText;
				if (result.event !== null) {
					yield result.event;
				}
			}
		}

		yield { type: "done" };
	}

	private processSseLine(
		line: string,
		eventType: string,
		accumulatedText: string,
	): { eventType: string; accumulatedText: string; event: ChatEvent | null } {
		if (line === "") return { eventType: "", accumulatedText, event: null };

		if (line.startsWith("event: ")) {
			return { eventType: line.slice(7).trim(), accumulatedText, event: null };
		}

		if (line.startsWith("data: ")) {
			const payload = line.slice(6).trim();
			try {
				return this.handleSseEvent(eventType, payload, accumulatedText);
			} catch (error) {
				throw new Error(
					`Failed to handle SSE event "${eventType}": ${payload}. Error: ${error}`,
				);
			}
		}

		return { eventType, accumulatedText, event: null };
	}

	private handleSseEvent(
		eventType: string,
		payload: string,
		accumulatedText: string,
	): { eventType: string; accumulatedText: string; event: ChatEvent | null } {
		const data = JSON.parse(payload);

		switch (eventType) {
			case "first_chunk":
				this.sessions[this.config.assistantName ?? ""] = {
					sessionId: data.session_id,
				};
				if (this.shouldPersistSessions()) {
					writeJsonObject(EneoSession.SESSION_ID_KEY, this.sessions);
				}
				return { eventType, accumulatedText, event: null };
			case "text":
				accumulatedText += data.answer;
				return {
					eventType,
					accumulatedText,
					event: { type: "text", content: accumulatedText },
				};
			case "tool_call":
				return { eventType, accumulatedText, event: { type: "tool_call" } };
			case "error":
				throw new Error(`Chat error: ${payload}`);
			default:
				return { eventType, accumulatedText, event: null };
		}
	}

	private parseErrorMessage(rawBody: string): string {
		try {
			const parsed = JSON.parse(rawBody) as {
				message?: unknown;
				error?: unknown;
			};
			if (typeof parsed.message === "string" && parsed.message.length > 0) {
				return parsed.message;
			}
			if (typeof parsed.error === "string" && parsed.error.length > 0) {
				return parsed.error;
			}
		} catch {
			// Fall through to raw body
		}
		return rawBody;
	}

	private shouldPersistSessions(): boolean {
		return this.config.persistSession ?? true;
	}
}