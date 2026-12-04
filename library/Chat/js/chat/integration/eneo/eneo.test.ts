import Eneo from "./eneo";

type TestEvent = { type: "text"; content: string } | { type: "tool_call" } | { type: "done" };

function createSession(events: TestEvent[] = [], error: Error | null = null) {
	return {
		ask: jest.fn(async function* () {
			for (const event of events) {
				yield event;
			}
			if (error) {
				throw error;
			}
		}),
		clearSessionForAssistant: jest.fn(),
	};
}

function createSetup(session = createSession()) {
	const replyMessage = { id: "reply" };
	const chatElement = document.createElement("div");
	const chat = {
		getElement: jest.fn().mockReturnValue(chatElement),
		setDefaultShouldPersist: jest.fn(),
		showTypingIndicator: jest.fn(),
		hideTypingIndicator: jest.fn(),
		disableSend: jest.fn(),
		enableSend: jest.fn(),
		addMessage: jest.fn().mockReturnValue(replyMessage),
		editMessage: jest.fn(),
	};
	const markdownParser = {
		render: jest.fn((content: string) => `<p>${content}</p>`),
		utils: {
			escapeHtml: jest.fn((content: string) => content),
		},
	};
	const feedbackFactory = {
		create: jest.fn(),
	};
	const feedbackApi = {
		postStat: jest.fn(),
	};
	const clearAction = {
		addListener: jest.fn(),
	};
	const uiManager = {
		clearActions: jest.fn(),
		addMinimizeAction: jest.fn(),
		addCloseAction: jest.fn(),
		addClearAction: jest.fn().mockReturnValue(clearAction),
		setTitle: jest.fn(),
		setAvatar: jest.fn(),
	};
	const sessionFactory = {
		create: jest.fn().mockReturnValue(session),
	};

	const eneo = new Eneo(
		sessionFactory as any,
		chat,
		markdownParser as any,
		feedbackFactory as any,
		feedbackApi as any,
		uiManager as any,
		"Ava",
		"https://example.com/ava.png",
		true,
	);

	return {
		eneo,
		session,
		chat,
		chatElement,
		replyMessage,
		feedbackFactory,
		feedbackApi,
		clearAction,
		uiManager,
	};
}

function dispatchUserMessage(chatElement: HTMLElement, content: string, isReply = false): void {
	chatElement.dispatchEvent(
		new CustomEvent("chat:message-added", {
			detail: {
				getIsReply: () => isReply,
				getContent: () => content,
			},
		}),
	);
}

// sendMessage is not awaited by the event listener, so let the async generator run to the end
const flushPromises = (): Promise<void> => new Promise((resolve) => setTimeout(resolve, 0));

describe("Eneo", () => {
	it("registers one minimize and one clear action during init", async () => {
		// Arrange
		const { eneo, clearAction, uiManager } = createSetup();
		const createNewEneoSessionSpy = jest.spyOn(eneo, "createNewEneoSession");

		// Act
		await eneo.init();
		const onClear = clearAction.addListener.mock.calls[0][0] as () => void;
		onClear();

		// Assert
		expect(uiManager.clearActions).toHaveBeenCalledTimes(1);
		expect(uiManager.addMinimizeAction).toHaveBeenCalledTimes(1);
		expect(uiManager.addCloseAction).not.toHaveBeenCalled();
		expect(uiManager.addClearAction).toHaveBeenCalledTimes(1);
		expect(uiManager.setAvatar).toHaveBeenCalledWith("https://example.com/ava.png");
		expect(clearAction.addListener).toHaveBeenCalledTimes(1);
		expect(createNewEneoSessionSpy).toHaveBeenCalledTimes(1);
	});

	describe("sending messages", () => {
		afterEach(() => {
			delete (globalThis as any).municipioChatLocale;
			jest.restoreAllMocks();
		});

		it("ignores messages that are replies", async () => {
			// Arrange
			const { eneo, session, chatElement } = createSetup();
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej", true);
			await flushPromises();

			// Assert
			expect(session.ask).not.toHaveBeenCalled();
		});

		it("shows the typing indicator and disables send while waiting", async () => {
			// Arrange
			const { eneo, session, chat, chatElement } = createSetup(createSession([{ type: "done" }]));
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(session.ask).toHaveBeenCalledWith("Hej");
			expect(chat.showTypingIndicator).toHaveBeenCalledTimes(1);
			expect(chat.disableSend).toHaveBeenCalledTimes(1);
		});

		it("creates the reply on the first text and edits it on later text", async () => {
			// Arrange
			const { eneo, chat, chatElement, replyMessage } = createSetup(
				createSession([
					{ type: "text", content: "Hej" },
					{ type: "text", content: "Hej där" },
					{ type: "done" },
				]),
			);
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(chat.addMessage).toHaveBeenCalledTimes(1);
			expect(chat.addMessage).toHaveBeenCalledWith("<p>Hej</p>", true);
			expect(chat.editMessage).toHaveBeenLastCalledWith("<p>Hej där</p>", replyMessage);
		});

		it("hides the typing indicator before the reply is added", async () => {
			// Arrange
			const { eneo, chat, chatElement } = createSetup(
				createSession([{ type: "text", content: "Hej" }, { type: "done" }]),
			);
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(chat.hideTypingIndicator.mock.invocationCallOrder[0]).toBeLessThan(
				chat.addMessage.mock.invocationCallOrder[0],
			);
		});

		it("adds feedback to the reply and posts a message stat when done", async () => {
			// Arrange
			const { eneo, chat, chatElement, replyMessage, feedbackFactory, feedbackApi } = createSetup(
				createSession([{ type: "text", content: "Hej" }, { type: "done" }]),
			);
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(feedbackFactory.create).toHaveBeenCalledWith(replyMessage);
			expect(feedbackApi.postStat).toHaveBeenCalledWith("message");
			expect(chat.enableSend).toHaveBeenCalledTimes(1);
		});

		it("keeps the typing indicator and adds no reply when only a tool call is made", async () => {
			// Arrange
			const { eneo, chat, chatElement, feedbackFactory, feedbackApi } = createSetup(
				createSession([{ type: "tool_call" }, { type: "done" }]),
			);
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(chat.addMessage).not.toHaveBeenCalled();
			expect(feedbackFactory.create).not.toHaveBeenCalled();
			expect(feedbackApi.postStat).toHaveBeenCalledWith("message");
			expect(chat.hideTypingIndicator).toHaveBeenCalledTimes(1);
			expect(chat.enableSend).toHaveBeenCalledTimes(1);
		});

		it("does not post a stat when nothing was received", async () => {
			// Arrange
			const { eneo, chat, chatElement, feedbackFactory, feedbackApi } = createSetup(
				createSession([{ type: "done" }]),
			);
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(chat.addMessage).not.toHaveBeenCalled();
			expect(feedbackFactory.create).not.toHaveBeenCalled();
			expect(feedbackApi.postStat).not.toHaveBeenCalled();
			expect(chat.enableSend).toHaveBeenCalledTimes(1);
		});

		it("adds the error message as a new reply when the request fails before any text", async () => {
			// Arrange
			(globalThis as any).municipioChatLocale = { errorMessage: "Något gick fel" };
			jest.spyOn(console, "error").mockImplementation(() => {});
			const { eneo, chat, chatElement } = createSetup(createSession([], new Error("Network")));
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(chat.addMessage).toHaveBeenCalledWith("Något gick fel", true);
			expect(chat.editMessage).not.toHaveBeenCalled();
			expect(chat.hideTypingIndicator).toHaveBeenCalled();
			expect(chat.enableSend).toHaveBeenCalledTimes(1);
		});

		it("replaces the reply with the error message when the request fails after text", async () => {
			// Arrange
			(globalThis as any).municipioChatLocale = { errorMessage: "Något gick fel" };
			jest.spyOn(console, "error").mockImplementation(() => {});
			const { eneo, chat, chatElement, replyMessage } = createSetup(
				createSession([{ type: "text", content: "Hej" }], new Error("Network")),
			);
			await eneo.init();

			// Act
			dispatchUserMessage(chatElement, "Hej");
			await flushPromises();

			// Assert
			expect(chat.addMessage).toHaveBeenCalledTimes(1);
			expect(chat.editMessage).toHaveBeenLastCalledWith("Något gick fel", replyMessage);
			expect(chat.enableSend).toHaveBeenCalledTimes(1);
		});
	});
});
