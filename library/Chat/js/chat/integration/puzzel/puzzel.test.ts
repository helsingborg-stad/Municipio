import Puzzel from "./puzzel";

type Stored = { conversationData?: unknown; authenticationData?: unknown } | null;

const storedConversation = {
	conversationData: { conversationId: "stored-conversation" },
	authenticationData: { access_token: "stored-token" },
};

const createPuzzel = ({
	stored = null as Stored,
	isAvailable = jest.fn().mockResolvedValue(true),
	authenticate = jest.fn().mockResolvedValue({ access_token: "new-token" }),
	getConversationStatus = jest.fn().mockResolvedValue([{ status: "IN_QUEUE" }]),
} = {}) => {
	let storage: Stored = stored;

	const deps = {
		puzzelAuthenticator: { authenticate, getAccessToken: jest.fn(), clearAuthentication: jest.fn() },
		puzzelAvailabilityManager: { isAvailable },
		puzzelConversationManager: {
			stopListening: jest.fn(),
			getCurrentConversation: jest.fn().mockResolvedValue(["message"]),
			getCurrentMetaData: jest.fn().mockResolvedValue(["meta"]),
			startConversation: jest.fn().mockResolvedValue({ conversationId: "new-conversation" }),
			sendUserJoinEventToConversation: jest.fn().mockResolvedValue(undefined),
			sendUserLeaveEvent: jest.fn().mockResolvedValue(undefined),
			listenForMetaData: jest.fn().mockResolvedValue(undefined),
			listenForConversation: jest.fn().mockResolvedValue(undefined),
			listenForConversationStatus: jest.fn().mockResolvedValue(undefined),
			stopListeningForConversationStatus: jest.fn(),
			resetConversationId: jest.fn(),
			getConversationStatus,
		},
		conversationStorageManager: {
			getLocalStorage: jest.fn(() => storage),
			setLocalStorage: jest.fn((conversationData, authenticationData) => {
				storage = { conversationData, authenticationData };
			}),
			clearLocalStorage: jest.fn(() => {
				storage = null;
			}),
			updateLastActivity: jest.fn(),
			clearChatBubbleOpenState: jest.fn(),
		},
		typingIndicatorHandler: { clearTypingState: jest.fn(), handleMetaDataEvent: jest.fn() },
		incomingMessageHandler: { handleConversationEvent: jest.fn() },
		outgoingChatHandler: { register: jest.fn() },
		agentLeftHandler: { handleMetaDataEvent: jest.fn() },
		agentJoinedHandler: { handleMetaDataEvent: jest.fn() },
		chatHistoryHandler: { load: jest.fn() },
		chatStatusHandler: {
			getStatus: jest.fn((statuses) => (statuses?.length ? statuses[statuses.length - 1] : null)),
			getCurrentStatus: jest.fn(),
			handleStatusEvent: jest.fn(),
		},
		chatHandler: {
			setDefaultPersistedState: jest.fn(),
			startNewSession: jest.fn(),
			endSession: jest.fn(),
			addInfo: jest.fn(),
			setBannerContent: jest.fn(),
			displayBanner: jest.fn(),
			disable: jest.fn(),
			enable: jest.fn(),
			clearMessages: jest.fn(),
			close: jest.fn(),
			onElementClick: jest.fn(),
		},
		uiManager: {
			setTitle: jest.fn(),
			setAvatar: jest.fn(),
			clearActions: jest.fn(),
			addMinimizeAction: jest.fn(),
			addClearAction: jest.fn(),
			addCloseAction: jest.fn().mockReturnValue({ addListener: jest.fn() }),
		},
		puzzelConfig: {
			getName: jest.fn().mockReturnValue("Puzzel Assistant"),
			getAvatar: jest.fn().mockReturnValue("https://example.com/puzzel.png"),
		},
		bannerDataManager: {
			getQueueBannerContent: jest.fn(),
			getChatInactiveBannerContent: jest.fn(),
			getErrorBannerContent: jest.fn().mockReturnValue("Error"),
			getUserLeftContent: jest.fn().mockReturnValue("User left banner"),
		},
		infoDataManager: {
			getAgentJoinedInfoContent: jest.fn(),
			getAgentLeftInfoContent: jest.fn(),
			getUserLeftInfoContent: jest.fn().mockReturnValue("User left"),
			getInfoContentFromType: jest.fn(),
		},
	};

	const puzzel = new Puzzel(
		deps.puzzelAuthenticator as any,
		deps.puzzelAvailabilityManager as any,
		deps.puzzelConversationManager as any,
		deps.conversationStorageManager as any,
		deps.typingIndicatorHandler as any,
		deps.incomingMessageHandler as any,
		deps.outgoingChatHandler as any,
		deps.agentLeftHandler as any,
		deps.agentJoinedHandler as any,
		deps.chatHistoryHandler as any,
		deps.chatStatusHandler as any,
		deps.chatHandler as any,
		deps.uiManager as any,
		deps.puzzelConfig as any,
		deps.bannerDataManager as any,
		deps.infoDataManager as any,
	);

	return { puzzel, ...deps, getStorage: () => storage };
};

describe("Puzzel", () => {
	beforeEach(() => {
		jest.spyOn(console, "error").mockImplementation(() => {});
	});

	afterEach(() => {
		jest.restoreAllMocks();
	});

	describe("without an ongoing conversation", () => {
		it("starts a new conversation and sets up the chat", async () => {
			const { puzzel, uiManager, puzzelConversationManager, outgoingChatHandler, chatHandler, getStorage } = createPuzzel();

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
			expect(chatHandler.startNewSession).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.sendUserJoinEventToConversation).toHaveBeenCalledTimes(1);
			expect(getStorage()).toEqual({
				conversationData: { conversationId: "new-conversation" },
				authenticationData: { access_token: "new-token" },
			});
			expect(outgoingChatHandler.register).toHaveBeenCalledTimes(1);
			expect(uiManager.setTitle).toHaveBeenCalledWith("Puzzel Assistant");
			expect(uiManager.setAvatar).toHaveBeenCalledWith("https://example.com/puzzel.png");
			expect(uiManager.clearActions).toHaveBeenCalledTimes(1);
			expect(uiManager.addMinimizeAction).toHaveBeenCalledTimes(1);
			expect(uiManager.addCloseAction).toHaveBeenCalledTimes(1);
		});

		it("returns false when the chat is closed, so the chat can be removed", async () => {
			const { puzzel, uiManager, puzzelAvailabilityManager, puzzelConversationManager, outgoingChatHandler, chatHandler } =
				createPuzzel({ isAvailable: jest.fn().mockResolvedValue(false) });

			const initialized = await puzzel.init();

			expect(initialized).toBe(false);
			expect(puzzelAvailabilityManager.isAvailable).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(outgoingChatHandler.register).not.toHaveBeenCalled();
			expect(uiManager.addMinimizeAction).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
		});

		it("locks the session and shows the user left banner when close is confirmed", async () => {
			// Arrange
			const { puzzel, chatHandler, uiManager, puzzelConversationManager } = createPuzzel();
			await puzzel.init();
			const closeAction = uiManager.addCloseAction.mock.results[0].value;
			const confirm = closeAction.addListener.mock.calls[0][0];

			// Act
			confirm();

			// Assert
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("User left banner");
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.sendUserLeaveEvent).toHaveBeenCalledTimes(1);
			expect(chatHandler.addInfo).toHaveBeenCalledWith("User left");
		});

		it.each(["agent", "visitor", "other"])("locks the session when a %s leaves", async (senderRole) => {
			// Arrange
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel();
			await puzzel.init();
			const onMetadata = puzzelConversationManager.listenForMetaData.mock.calls[0][0];

			// Act
			onMetadata({ type: "participantLeaveEvent", senderRole });

			// Assert
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
		});

		it("returns false when authentication throws", async () => {
			const { puzzel, puzzelAvailabilityManager } = createPuzzel({
				authenticate: jest.fn().mockRejectedValue(new Error("Authentication failed")),
			});

			expect(await puzzel.init()).toBe(false);
			expect(puzzelAvailabilityManager.isAvailable).not.toHaveBeenCalled();
		});

		it("retries once and returns false when a new conversation never gets a status, clearing storage", async () => {
			const { puzzel, puzzelConversationManager, chatHandler, getStorage } = createPuzzel({
				getConversationStatus: jest.fn().mockResolvedValue([]),
			});

			const initialized = await puzzel.init();

			expect(initialized).toBe(false);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(2);
			expect(getStorage()).toBeNull();
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
		});
	});

	describe("with an ongoing conversation", () => {
		it("resumes it and loads the history without starting a new conversation", async () => {
			const { puzzel, puzzelAuthenticator, puzzelConversationManager, chatHistoryHandler, chatStatusHandler, conversationStorageManager } =
				createPuzzel({ stored: storedConversation });

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(chatHistoryHandler.load).toHaveBeenCalledWith(["message"], ["meta"]);
			expect(chatStatusHandler.handleStatusEvent).toHaveBeenCalledWith({ status: "IN_QUEUE" });
			expect(puzzelConversationManager.getConversationStatus).toHaveBeenCalledTimes(1);
			expect(puzzelAuthenticator.authenticate).not.toHaveBeenCalled();
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(conversationStorageManager.clearLocalStorage).not.toHaveBeenCalled();
		});

		it("resumes it outside opening hours, since the agent may still be in the conversation", async () => {
			const isAvailable = jest.fn().mockResolvedValue(false);
			const { puzzel } = createPuzzel({ stored: storedConversation, isAvailable });

			expect(await puzzel.init()).toBe(puzzel);
			expect(isAvailable).not.toHaveBeenCalled();
		});

		it("starts a fresh conversation when the stored one is stale, and returns that result", async () => {
			const { puzzel, puzzelConversationManager, chatHistoryHandler, chatHandler, getStorage } = createPuzzel({
				stored: storedConversation,
				getConversationStatus: jest.fn()
					.mockResolvedValueOnce([])
					.mockResolvedValue([{ status: "IN_QUEUE" }]),
			});

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(puzzelConversationManager.resetConversationId).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
			expect(chatHistoryHandler.load).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
			expect(getStorage()?.conversationData).toEqual({ conversationId: "new-conversation" });
		});

		it("starts a fresh conversation when fetching the stored status throws", async () => {
			const { puzzel, puzzelConversationManager } = createPuzzel({
				stored: storedConversation,
				getConversationStatus: jest.fn()
					.mockRejectedValueOnce(new Error("401"))
					.mockResolvedValue([{ status: "IN_QUEUE" }]),
			});

			expect(await puzzel.init()).toBe(puzzel);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
		});

		it("keeps the chat and shows an error when neither resuming nor restarting works", async () => {
			const { puzzel, chatHandler, uiManager, outgoingChatHandler, puzzelConversationManager, getStorage } = createPuzzel({
				stored: storedConversation,
				isAvailable: jest.fn().mockResolvedValue(false),
				getConversationStatus: jest.fn().mockResolvedValue([]),
			});

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Error");
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(uiManager.setTitle).toHaveBeenCalledWith("Puzzel Assistant");
			expect(uiManager.addCloseAction).toHaveBeenCalledTimes(1);
			expect(outgoingChatHandler.register).not.toHaveBeenCalled();
			expect(puzzelConversationManager.listenForConversation).not.toHaveBeenCalled();
			expect(getStorage()).toBeNull();
		});
	});

	describe("clear chat", () => {
		it("clears the stored conversation, the visitor token and the messages, then closes the chat, when the clear chat button is clicked", async () => {
			const { puzzel, chatHandler, puzzelConversationManager, typingIndicatorHandler, conversationStorageManager, puzzelAuthenticator, getStorage } = createPuzzel({
				stored: storedConversation,
			});

			await puzzel.init();

			expect(chatHandler.onElementClick).toHaveBeenCalledWith("[data-js-clear-chat]", expect.any(Function));

			puzzelConversationManager.stopListening.mockClear();
			puzzelConversationManager.resetConversationId.mockClear();
			typingIndicatorHandler.clearTypingState.mockClear();
			const onClearChat = chatHandler.onElementClick.mock.calls[0][1];

			onClearChat(new Event("click"));

			expect(puzzelConversationManager.stopListening).toHaveBeenCalledTimes(1);
			expect(typingIndicatorHandler.clearTypingState).toHaveBeenCalledTimes(1);
			expect(conversationStorageManager.clearLocalStorage).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.resetConversationId).toHaveBeenCalledTimes(1);
			expect(conversationStorageManager.clearChatBubbleOpenState).toHaveBeenCalledTimes(1);
			expect(puzzelAuthenticator.clearAuthentication).toHaveBeenCalledTimes(1);
			expect(chatHandler.clearMessages).toHaveBeenCalledTimes(1);
			expect(chatHandler.close).toHaveBeenCalledTimes(1);
			expect(getStorage()).toBeNull();
		});

		it("stops listening before resetting the conversation id, so the old listeners are the ones stopped", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });

			await puzzel.init();
			puzzelConversationManager.stopListening.mockClear();
			puzzelConversationManager.resetConversationId.mockClear();

			chatHandler.onElementClick.mock.calls[0][1](new Event("click"));

			expect(puzzelConversationManager.stopListening.mock.invocationCallOrder[0])
				.toBeLessThan(puzzelConversationManager.resetConversationId.mock.invocationCallOrder[0]);
		});

		it("keeps the bubble's open state and does not close it when starting a new chat instead", async () => {
			const { puzzel, chatHandler, conversationStorageManager } = createPuzzel({ stored: storedConversation });

			await puzzel.init();
			await getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(conversationStorageManager.clearChatBubbleOpenState).not.toHaveBeenCalled();
			expect(chatHandler.close).not.toHaveBeenCalled();
		});

		it("does not register the clear chat listener when the chat could not connect", async () => {
			const { puzzel, chatHandler } = createPuzzel({ isAvailable: jest.fn().mockResolvedValue(false) });

			await puzzel.init();

			expect(chatHandler.onElementClick).not.toHaveBeenCalled();
		});
	});

	describe("new chat", () => {
		it("forgets the ended conversation and starts a new one in the open chat", async () => {
			const {
				puzzel, chatHandler, puzzelConversationManager, puzzelAuthenticator, uiManager, chatStatusHandler, getStorage,
			} = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			puzzelConversationManager.listenForConversation.mockClear();
			puzzelConversationManager.listenForMetaData.mockClear();
			puzzelConversationManager.listenForConversationStatus.mockClear();
			chatStatusHandler.handleStatusEvent.mockClear();

			await getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(puzzelAuthenticator.clearAuthentication).toHaveBeenCalledTimes(1);
			expect(chatHandler.clearMessages).toHaveBeenCalledTimes(1);
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(false);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
			expect(chatHandler.startNewSession).toHaveBeenCalledTimes(1);
			expect(getStorage()).toEqual({
				conversationData: { conversationId: "new-conversation" },
				authenticationData: { access_token: "new-token" },
			});
			expect(chatStatusHandler.handleStatusEvent).toHaveBeenCalledWith({ status: "IN_QUEUE" });
			expect(puzzelConversationManager.listenForConversationStatus).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.listenForMetaData).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.listenForConversation).toHaveBeenCalledTimes(1);
			// One-time setup is not repeated.
			expect(uiManager.setTitle).toHaveBeenCalledTimes(1);
			expect(chatHandler.onElementClick).toHaveBeenCalledTimes(2);
		});

		it("stops the ended conversation's listeners before resetting its id", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			puzzelConversationManager.stopListening.mockClear();
			puzzelConversationManager.resetConversationId.mockClear();

			await getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(puzzelConversationManager.stopListening.mock.invocationCallOrder[0])
				.toBeLessThan(puzzelConversationManager.resetConversationId.mock.invocationCallOrder[0]);
		});

		it("shows an error and keeps the chat ended when a new conversation cannot be started", async () => {
			const isAvailable = jest.fn().mockResolvedValue(true);
			const { puzzel, chatHandler, puzzelConversationManager, getStorage } = createPuzzel({ stored: storedConversation, isAvailable });
			await puzzel.init();
			isAvailable.mockResolvedValue(false);
			chatHandler.endSession.mockClear();

			await getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).toHaveBeenLastCalledWith("Error");
			expect(chatHandler.displayBanner).toHaveBeenLastCalledWith(true);
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(getStorage()).toBeNull();
		});

		it("shows an error when the new conversation's listeners fail to start, and clears it again", async () => {
			const { puzzel, chatHandler, puzzelConversationManager, getStorage } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			puzzelConversationManager.listenForConversation.mockRejectedValueOnce(new Error("Polling failed"));

			await getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(chatHandler.setBannerContent).toHaveBeenLastCalledWith("Error");
			expect(chatHandler.endSession).toHaveBeenCalled();
			expect(getStorage()).toBeNull();
		});

		it("ignores further clicks while a new conversation is being started", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			const onNewChat = getClickListener(chatHandler, "[data-js-new-chat]");

			await Promise.all([onNewChat(new Event("click")), onNewChat(new Event("click"))]);

			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
		});

		it("does not register the new chat listener when the chat could not connect", async () => {
			const { puzzel, chatHandler } = createPuzzel({ isAvailable: jest.fn().mockResolvedValue(false) });

			await puzzel.init();

			expect(chatHandler.onElementClick).not.toHaveBeenCalled();
		});
	});
});

function getClickListener(chatHandler: { onElementClick: jest.Mock }, selector: string): (event: Event) => Promise<void> | void {
	const call = chatHandler.onElementClick.mock.calls.find(([registeredSelector]) => registeredSelector === selector);

	if (!call) {
		throw new Error(`No click listener registered for ${selector}`);
	}

	return call[1];
}
