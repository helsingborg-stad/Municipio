import Puzzel from "./puzzel";
import { downloadFile } from "../../helper/downloadFile";

jest.mock("../../helper/downloadFile", () => ({ downloadFile: jest.fn() }));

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
	isAvailableCached = jest.fn().mockResolvedValue(true),
} = {}) => {
	let storage: Stored = stored;
	const waitingInfo = { delete: jest.fn() };
	const chatEndedActions = document.createElement("div");
	const mailForm = createMailForm();
	let sessionEnded = false;
	const sessionEndedListeners: Array<() => void> = [];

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
			sendEmail: jest.fn().mockResolvedValue(undefined),
			listenForMetaData: jest.fn().mockResolvedValue(undefined),
			listenForConversation: jest.fn().mockResolvedValue(undefined),
			listenForConversationStatus: jest.fn().mockResolvedValue(undefined),
			stopListeningForConversationStatus: jest.fn(),
			resetConversationId: jest.fn(),
			downloadPdf: jest.fn().mockResolvedValue(new Blob(["pdf"], { type: "application/pdf" })),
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
		titleHandler: { setAgentName: jest.fn(), clearAgentName: jest.fn(), showTitle: jest.fn() },
		chatStatusHandler: {
			getStatus: jest.fn((statuses) => (statuses?.length ? statuses[statuses.length - 1] : null)),
			getCurrentStatus: jest.fn(),
			handleStatusEvent: jest.fn(),
		},
		chatHandler: {
			setDefaultPersistedState: jest.fn(),
			// Remembers whether the session ended, like the real ChatHandler, and notifies when it does.
			startNewSession: jest.fn(() => { sessionEnded = false; }),
			endSession: jest.fn(() => {
				if (!sessionEnded) {
					sessionEnded = true;
					sessionEndedListeners.forEach((listener) => listener());
				}
			}),
			isSessionEnded: jest.fn(() => sessionEnded),
			onSessionEnded: jest.fn((listener: () => void) => { sessionEndedListeners.push(listener); }),
			addInfo: jest.fn().mockReturnValue(waitingInfo),
			setBannerContent: jest.fn(),
			displayBanner: jest.fn(),
			disable: jest.fn(),
			enable: jest.fn(),
			clearMessages: jest.fn(),
			close: jest.fn(),
			onElementClick: jest.fn(),
			onFormSubmit: jest.fn(),
			setFooterContent: jest.fn(),
			clearFooterContent: jest.fn(),
			displayFooter: jest.fn(),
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
			getChatClosedBannerContent: jest.fn().mockReturnValue("Closed"),
			getUserLeftContent: jest.fn().mockReturnValue("User left banner"),
		},
		footerDataManager: {
			getChatEndedContent: jest.fn().mockReturnValue(chatEndedActions),
			getMailFormContent: jest.fn().mockReturnValue(mailForm),
		},
		cachedAvailability: { isAvailable: isAvailableCached },
		infoDataManager: {
			getWaitingForAgentInfoContent: jest.fn().mockReturnValue("Waiting for an agent"),
			getAgentJoinedInfoContent: jest.fn(),
			getAgentLeftInfoContent: jest.fn(),
			getUserLeftInfoContent: jest.fn().mockReturnValue("User left"),
			getMailSentInfoContent: jest.fn().mockReturnValue("Mail sent"),
			getMailNotSentInfoContent: jest.fn().mockReturnValue("Mail not sent"),
			getInfoContentFromType: jest.fn(),
		},
	};

	const puzzel = new Puzzel(deps as any);

	return { puzzel, ...deps, waitingInfo, chatEndedActions, mailForm, getStorage: () => storage };
};

describe("Puzzel", () => {
	beforeEach(() => {
		jest.spyOn(console, "error").mockImplementation(() => {});
	});

	afterEach(() => {
		jest.restoreAllMocks();
	});

	describe("check on page load", () => {
		it.each([true, false])("uses the cached availability (%p) and starts nothing", async (available) => {
			const { puzzel, cachedAvailability, puzzelAvailabilityManager, puzzelAuthenticator, titleHandler, outgoingChatHandler } =
				createPuzzel({ isAvailableCached: jest.fn().mockResolvedValue(available) });

			const canStart = await puzzel.canStart();

			expect(canStart).toBe(available);
			expect(cachedAvailability.isAvailable).toHaveBeenCalledTimes(1);
			expect(puzzelAvailabilityManager.isAvailable).not.toHaveBeenCalled();
			expect(puzzelAuthenticator.authenticate).not.toHaveBeenCalled();
			expect(titleHandler.showTitle).not.toHaveBeenCalled();
			expect(outgoingChatHandler.register).not.toHaveBeenCalled();
		});

		it("cannot start when the availability check throws", async () => {
			const { puzzel } = createPuzzel({ isAvailableCached: jest.fn().mockRejectedValue(new Error("Network error")) });

			expect(await puzzel.canStart()).toBe(false);
		});

		it("can always start with an ongoing conversation, even outside opening hours", async () => {
			const { puzzel, cachedAvailability } = createPuzzel({
				stored: storedConversation,
				isAvailableCached: jest.fn().mockResolvedValue(false),
			});

			expect(await puzzel.canStart()).toBe(true);
			expect(cachedAvailability.isAvailable).not.toHaveBeenCalled();
		});

		it("asks Puzzel again, without the cache, when the chat is opened", async () => {
			const { puzzel, cachedAvailability, puzzelAvailabilityManager } = createPuzzel();
			await puzzel.canStart();

			await puzzel.init();

			expect(cachedAvailability.isAvailable).toHaveBeenCalledTimes(1);
			expect(puzzelAvailabilityManager.isAvailable).toHaveBeenCalledTimes(1);
		});
	});

	describe("without an ongoing conversation", () => {
		it("sets up the chat without starting a conversation when Puzzel is available", async () => {
			const { puzzel, uiManager, titleHandler, puzzelAvailabilityManager, puzzelConversationManager, outgoingChatHandler, getStorage } = createPuzzel();

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(puzzelAvailabilityManager.isAvailable).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(puzzelConversationManager.listenForConversation).not.toHaveBeenCalled();
			expect(getStorage()).toBeNull();
			expect(outgoingChatHandler.register).toHaveBeenCalledTimes(1);
			expect(titleHandler.showTitle).toHaveBeenCalledTimes(1);
			expect(uiManager.setAvatar).toHaveBeenCalledWith("https://example.com/puzzel.png");
			expect(uiManager.clearActions).toHaveBeenCalledTimes(1);
			expect(uiManager.addMinimizeAction).toHaveBeenCalledTimes(1);
			expect(uiManager.addCloseAction).toHaveBeenCalledTimes(1);
		});

		it.each([
			["Puzzel is unavailable", jest.fn().mockResolvedValue(false)],
			["the availability check throws", jest.fn().mockRejectedValue(new Error("Network error"))],
		])("returns false without setting up the chat when %s, so the next assistant is tried", async (_label, isAvailable) => {
			jest.spyOn(console, "error").mockImplementation(() => {});
			const { puzzel, uiManager, puzzelConversationManager, outgoingChatHandler, chatHandler } = createPuzzel({ isAvailable });

			const initialized = await puzzel.init();

			expect(initialized).toBe(false);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(outgoingChatHandler.register).not.toHaveBeenCalled();
			expect(chatHandler.onElementClick).not.toHaveBeenCalled();
			expect(uiManager.addCloseAction).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
		});

		it("starts the conversation on the first message, which puts the user in the queue", async () => {
			const { puzzel, outgoingChatHandler, puzzelAvailabilityManager, puzzelConversationManager, chatHandler, chatStatusHandler, getStorage } = createPuzzel();
			await puzzel.init();
			const starter = getConversationStarter(outgoingChatHandler);

			expect(starter.hasConversation()).toBe(false);

			const started = await starter.ensureConversation();

			expect(started).toBe(true);
			expect(starter.hasConversation()).toBe(true);
			expect(chatHandler.disable).toHaveBeenCalledTimes(1);
			expect(puzzelAvailabilityManager.isAvailable).toHaveBeenCalledTimes(2);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
			expect(chatHandler.startNewSession).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.sendUserJoinEventToConversation).toHaveBeenCalledTimes(1);
			expect(getStorage()).toEqual({
				conversationData: { conversationId: "new-conversation" },
				authenticationData: { access_token: "new-token" },
			});
			expect(chatStatusHandler.handleStatusEvent).toHaveBeenCalledWith({ status: "IN_QUEUE" });
			expect(puzzelConversationManager.listenForConversationStatus).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.listenForMetaData).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.listenForConversation).toHaveBeenCalledTimes(1);
		});

		it("starts the conversation only once for messages sent while it is starting, and reuses it afterwards", async () => {
			const { puzzel, outgoingChatHandler, puzzelConversationManager } = createPuzzel();
			await puzzel.init();
			const starter = getConversationStarter(outgoingChatHandler);

			const results = await Promise.all([starter.ensureConversation(), starter.ensureConversation()]);
			const later = await starter.ensureConversation();

			expect(results).toEqual([true, true]);
			expect(later).toBe(true);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
		});

		it("shows that the chat is closed when Puzzel has become unavailable by the first message", async () => {
			const isAvailable = jest.fn().mockResolvedValueOnce(true).mockResolvedValue(false);
			const { puzzel, outgoingChatHandler, puzzelConversationManager, chatHandler, getStorage } = createPuzzel({ isAvailable });
			await puzzel.init();

			const started = await getConversationStarter(outgoingChatHandler).ensureConversation();

			expect(started).toBe(false);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Closed");
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(getStorage()).toBeNull();
		});

		it.each([
			["authentication fails", { authenticate: jest.fn().mockRejectedValue(new Error("401")) }],
			["the availability check throws", { isAvailable: jest.fn().mockResolvedValueOnce(true).mockRejectedValue(new Error("Network error")) }],
		])("shows an error when %s at the first message", async (_label, options) => {
			jest.spyOn(console, "error").mockImplementation(() => {});
			const { puzzel, outgoingChatHandler, puzzelConversationManager, chatHandler, getStorage } = createPuzzel(options);
			await puzzel.init();

			const started = await getConversationStarter(outgoingChatHandler).ensureConversation();

			expect(started).toBe(false);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Error");
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(getStorage()).toBeNull();
		});

		it("shows an error and clears the new conversation when its listeners fail to start", async () => {
			const { puzzel, outgoingChatHandler, puzzelConversationManager, chatHandler, getStorage } = createPuzzel();
			puzzelConversationManager.listenForConversation.mockRejectedValueOnce(new Error("Polling failed"));
			await puzzel.init();

			const started = await getConversationStarter(outgoingChatHandler).ensureConversation();

			expect(started).toBe(false);
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Error");
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(getStorage()).toBeNull();
		});

		it("only closes the chat when close is confirmed before the first message", async () => {
			const { puzzel, chatHandler, uiManager, puzzelConversationManager } = createPuzzel();
			await puzzel.init();
			const confirm = uiManager.addCloseAction.mock.results[0].value.addListener.mock.calls[0][0];

			const closeEvent = new Event("click", { cancelable: true });
			confirm(closeEvent);

			expect(closeEvent.defaultPrevented).toBe(false);
			expect(chatHandler.endSession).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
			expect(puzzelConversationManager.sendUserLeaveEvent).not.toHaveBeenCalled();
		});

		it("ends the conversation and keeps the chat open when close is confirmed during a conversation", async () => {
			const { puzzel, chatHandler, uiManager, outgoingChatHandler, puzzelConversationManager, chatEndedActions } = createPuzzel();
			await puzzel.init();
			await getConversationStarter(outgoingChatHandler).ensureConversation();
			const confirm = uiManager.addCloseAction.mock.results[0].value.addListener.mock.calls[0][0];

			const closeEvent = new Event("click", { cancelable: true });
			confirm(closeEvent);

			expect(closeEvent.defaultPrevented).toBe(true);
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("User left banner");
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.sendUserLeaveEvent).toHaveBeenCalledTimes(1);
			expect(chatHandler.addInfo).toHaveBeenCalledWith("User left");
			expect(chatHandler.setFooterContent).toHaveBeenCalledWith(chatEndedActions, true);
		});

		it("only closes the chat when close is confirmed after the conversation has ended", async () => {
			const { puzzel, chatHandler, uiManager, outgoingChatHandler, puzzelConversationManager } = createPuzzel();
			await puzzel.init();
			await getConversationStarter(outgoingChatHandler).ensureConversation();
			const confirm = uiManager.addCloseAction.mock.results[0].value.addListener.mock.calls[0][0];
			confirm(new Event("click", { cancelable: true }));
			chatHandler.addInfo.mockClear();
			const closeEvent = new Event("click", { cancelable: true });

			confirm(closeEvent);

			expect(closeEvent.defaultPrevented).toBe(false);
			expect(puzzelConversationManager.sendUserLeaveEvent).toHaveBeenCalledTimes(1);
			expect(chatHandler.addInfo).not.toHaveBeenCalled();
		});
	});

	describe("with an ongoing conversation", () => {
		it("shows the title after loading the history, so the agent named in it is kept", async () => {
			const { puzzel, chatHistoryHandler, titleHandler } = createPuzzel({ stored: storedConversation });

			await puzzel.init();

			expect(titleHandler.showTitle).toHaveBeenCalledTimes(1);
			expect(chatHistoryHandler.load.mock.invocationCallOrder[0])
				.toBeLessThan(titleHandler.showTitle.mock.invocationCallOrder[0]);
		});

		it("resumes it and loads the history without starting a new conversation", async () => {
			const { puzzel, puzzelAuthenticator, puzzelConversationManager, chatHistoryHandler, chatStatusHandler, conversationStorageManager, outgoingChatHandler } =
				createPuzzel({ stored: storedConversation });

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(chatHistoryHandler.load).toHaveBeenCalledWith(["message"], ["meta"]);
			expect(chatStatusHandler.handleStatusEvent).toHaveBeenCalledWith({ status: "IN_QUEUE" });
			expect(puzzelConversationManager.getConversationStatus).toHaveBeenCalledTimes(1);
			expect(puzzelAuthenticator.authenticate).not.toHaveBeenCalled();
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(conversationStorageManager.clearLocalStorage).not.toHaveBeenCalled();
			expect(getConversationStarter(outgoingChatHandler).hasConversation()).toBe(true);
		});

		it("sends messages to the resumed conversation without starting a new one", async () => {
			const { puzzel, outgoingChatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();

			expect(await getConversationStarter(outgoingChatHandler).ensureConversation()).toBe(true);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
		});

		it("resumes it outside opening hours, since the agent may still be in the conversation", async () => {
			const isAvailable = jest.fn().mockResolvedValue(false);
			const { puzzel } = createPuzzel({ stored: storedConversation, isAvailable });

			expect(await puzzel.init()).toBe(puzzel);
			expect(isAvailable).not.toHaveBeenCalled();
		});

		it.each([
			["the stored one is stale", jest.fn().mockResolvedValue([])],
			["fetching the stored status throws", jest.fn().mockRejectedValue(new Error("401"))],
		])("forgets it and waits for the first message when %s", async (_label, getConversationStatus) => {
			const { puzzel, puzzelConversationManager, chatHistoryHandler, chatHandler, getStorage } = createPuzzel({
				stored: storedConversation,
				getConversationStatus,
			});

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(puzzelConversationManager.resetConversationId).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(chatHistoryHandler.load).not.toHaveBeenCalled();
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
			expect(getStorage()).toBeNull();
		});

		it("forgets it and returns false when it cannot be resumed and Puzzel is unavailable", async () => {
			const { puzzel, chatHandler, uiManager, puzzelConversationManager, getStorage } = createPuzzel({
				stored: storedConversation,
				isAvailable: jest.fn().mockResolvedValue(false),
				getConversationStatus: jest.fn().mockResolvedValue([]),
			});

			const initialized = await puzzel.init();

			expect(initialized).toBe(false);
			expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
			expect(uiManager.addCloseAction).not.toHaveBeenCalled();
			expect(puzzelConversationManager.listenForConversation).not.toHaveBeenCalled();
			expect(getStorage()).toBeNull();
		});

		it.each(["agent", "visitor", "other"])("locks the session when a %s leaves", async (senderRole) => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			const onMetadata = puzzelConversationManager.listenForMetaData.mock.calls[0][0];

			onMetadata({ type: "participantLeaveEvent", senderRole });

			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
		});
	});

	describe("waiting for an agent", () => {
		it("is shown once, when the conversation starts", async () => {
			const { puzzel, outgoingChatHandler, chatHandler, puzzelConversationManager, waitingInfo } = createPuzzel();
			await puzzel.init();
			const starter = getConversationStarter(outgoingChatHandler);

			const starting = Promise.all([starter.ensureConversation(), starter.ensureConversation()]);

			// Added right away, before the start is awaited, so it ends up above the message being sent.
			expect(chatHandler.addInfo).toHaveBeenCalledWith("Waiting for an agent");
			await starting;
			await starter.ensureConversation();

			expect(chatHandler.addInfo).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
			expect(waitingInfo.delete).not.toHaveBeenCalled();
		});

		it("is not shown before the first message", async () => {
			const { puzzel, chatHandler } = createPuzzel();

			await puzzel.init();

			expect(chatHandler.addInfo).not.toHaveBeenCalled();
		});

		it("is removed again when the conversation could not be started", async () => {
			const isAvailable = jest.fn().mockResolvedValueOnce(true).mockResolvedValue(false);
			const { puzzel, outgoingChatHandler, waitingInfo } = createPuzzel({ isAvailable });
			await puzzel.init();

			expect(await getConversationStarter(outgoingChatHandler).ensureConversation()).toBe(false);
			expect(waitingInfo.delete).toHaveBeenCalledTimes(1);
		});

		it("is shown above the history of a resumed conversation", async () => {
			const { puzzel, chatHandler, chatHistoryHandler, outgoingChatHandler } = createPuzzel({ stored: storedConversation });

			await puzzel.init();
			await getConversationStarter(outgoingChatHandler).ensureConversation();

			expect(chatHandler.addInfo).toHaveBeenCalledTimes(1);
			expect(chatHandler.addInfo).toHaveBeenCalledWith("Waiting for an agent");
			expect(chatHandler.addInfo.mock.invocationCallOrder[0])
				.toBeLessThan(chatHistoryHandler.load.mock.invocationCallOrder[0]);
		});

		it("is not shown for a stored conversation that can no longer be resumed", async () => {
			const { puzzel, chatHandler } = createPuzzel({
				stored: storedConversation,
				getConversationStatus: jest.fn().mockResolvedValue([]),
			});

			await puzzel.init();

			expect(chatHandler.addInfo).not.toHaveBeenCalled();
		});
	});

	describe("polling", () => {
		it.each([
			["the agent leaves", "agent"],
			["the user leaves in another tab", "visitor"],
		])("stops when %s", async (_label, senderRole) => {
			const { puzzel, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			const onMetadata = puzzelConversationManager.listenForMetaData.mock.calls[0][0];
			puzzelConversationManager.stopListening.mockClear();

			onMetadata({ type: "participantLeaveEvent", senderRole });

			expect(puzzelConversationManager.stopListening).toHaveBeenCalledTimes(1);
		});

		it("stops when the user leaves with the close button, before the leave event is sent", async () => {
			const { puzzel, uiManager, outgoingChatHandler, puzzelConversationManager } = createPuzzel();
			await puzzel.init();
			await getConversationStarter(outgoingChatHandler).ensureConversation();
			const confirm = uiManager.addCloseAction.mock.results[0].value.addListener.mock.calls[0][0];
			puzzelConversationManager.stopListening.mockClear();

			const closeEvent = new Event("click", { cancelable: true });
			confirm(closeEvent);

			expect(puzzelConversationManager.stopListening).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.stopListening.mock.invocationCallOrder[0])
				.toBeLessThan(puzzelConversationManager.sendUserLeaveEvent.mock.invocationCallOrder[0]);
		});

		it("stops whenever the session ends, e.g. when the conversation is disconnected", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			puzzelConversationManager.stopListening.mockClear();

			chatHandler.endSession();

			expect(puzzelConversationManager.stopListening).toHaveBeenCalledTimes(1);
		});

		it("does not start for a conversation that had already ended, e.g. reloaded after the agent left", async () => {
			const { puzzel, chatHandler, chatHistoryHandler, puzzelConversationManager, getStorage } =
				createPuzzel({ stored: storedConversation });
			chatHistoryHandler.load.mockImplementation(() => chatHandler.endSession());

			const initialized = await puzzel.init();

			expect(initialized).toBe(puzzel);
			expect(puzzelConversationManager.listenForConversationStatus).not.toHaveBeenCalled();
			expect(puzzelConversationManager.listenForMetaData).not.toHaveBeenCalled();
			expect(puzzelConversationManager.listenForConversation).not.toHaveBeenCalled();
			expect(getStorage()).toEqual(storedConversation);
		});

		it("starts again for the next conversation after New chat", async () => {
			const { puzzel, chatHandler, outgoingChatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			chatHandler.endSession();
			getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));
			puzzelConversationManager.listenForConversation.mockClear();

			await getConversationStarter(outgoingChatHandler).ensureConversation();

			expect(puzzelConversationManager.listenForConversation).toHaveBeenCalledTimes(1);
		});
	});

	describe("clear chat", () => {
		it("clears the stored conversation, the visitor token and the messages, then closes the chat, when the clear chat button is clicked", async () => {
			const { puzzel, chatHandler, puzzelConversationManager, typingIndicatorHandler, conversationStorageManager, puzzelAuthenticator, titleHandler, getStorage } = createPuzzel({
				stored: storedConversation,
			});

			await puzzel.init();

			expect(chatHandler.onElementClick).toHaveBeenCalledWith("[data-js-clear-chat]", expect.any(Function));

			puzzelConversationManager.stopListening.mockClear();
			puzzelConversationManager.resetConversationId.mockClear();
			typingIndicatorHandler.clearTypingState.mockClear();

			getClickListener(chatHandler, "[data-js-clear-chat]")(new Event("click"));

			expect(puzzelConversationManager.stopListening).toHaveBeenCalledTimes(1);
			expect(typingIndicatorHandler.clearTypingState).toHaveBeenCalledTimes(1);
			expect(conversationStorageManager.clearLocalStorage).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.resetConversationId).toHaveBeenCalledTimes(1);
			expect(conversationStorageManager.clearChatBubbleOpenState).toHaveBeenCalledTimes(1);
			expect(puzzelAuthenticator.clearAuthentication).toHaveBeenCalledTimes(1);
			expect(chatHandler.clearMessages).toHaveBeenCalledTimes(1);
			expect(chatHandler.close).toHaveBeenCalledTimes(1);
			expect(titleHandler.clearAgentName).toHaveBeenCalledTimes(1);
			expect(getStorage()).toBeNull();
		});

		it("stops listening before resetting the conversation id, so the old listeners are the ones stopped", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });

			await puzzel.init();
			puzzelConversationManager.stopListening.mockClear();
			puzzelConversationManager.resetConversationId.mockClear();

			getClickListener(chatHandler, "[data-js-clear-chat]")(new Event("click"));

			expect(puzzelConversationManager.stopListening.mock.invocationCallOrder[0])
				.toBeLessThan(puzzelConversationManager.resetConversationId.mock.invocationCallOrder[0]);
		});
	});

	describe("new chat", () => {
		it("empties the chat and starts the new conversation with the user's next message", async () => {
			const { puzzel, chatHandler, outgoingChatHandler, puzzelConversationManager, puzzelAuthenticator, conversationStorageManager, titleHandler, getStorage } =
				createPuzzel({ stored: storedConversation });
			await puzzel.init();

			getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(puzzelAuthenticator.clearAuthentication).toHaveBeenCalledTimes(1);
			expect(chatHandler.clearMessages).toHaveBeenCalledTimes(1);
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(false);
			expect(chatHandler.startNewSession).toHaveBeenCalledTimes(1);
			expect(chatHandler.enable).toHaveBeenCalledTimes(1);
			expect(conversationStorageManager.clearChatBubbleOpenState).not.toHaveBeenCalled();
			expect(chatHandler.close).not.toHaveBeenCalled();
			expect(titleHandler.clearAgentName).toHaveBeenCalledTimes(1);
			expect(puzzelConversationManager.startConversation).not.toHaveBeenCalled();
			expect(getStorage()).toBeNull();

			expect(await getConversationStarter(outgoingChatHandler).ensureConversation()).toBe(true);
			expect(puzzelConversationManager.startConversation).toHaveBeenCalledTimes(1);
		});

		it("stops the ended conversation's listeners before resetting its id", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			puzzelConversationManager.stopListening.mockClear();
			puzzelConversationManager.resetConversationId.mockClear();

			getClickListener(chatHandler, "[data-js-new-chat]")(new Event("click"));

			expect(puzzelConversationManager.stopListening.mock.invocationCallOrder[0])
				.toBeLessThan(puzzelConversationManager.resetConversationId.mock.invocationCallOrder[0]);
		});
	});
	describe("chat ended footer", () => {
		it("shows the PDF and mail buttons when the conversation ends", async () => {
			const { puzzel, chatHandler, chatEndedActions } = createPuzzel({ stored: storedConversation });
			await puzzel.init();

			chatHandler.endSession();

			expect(chatHandler.setFooterContent).toHaveBeenCalledWith(chatEndedActions, true);
			expect(chatHandler.displayFooter).toHaveBeenCalledWith(true);
		});

		it("shows the buttons for a conversation that had already ended, e.g. reloaded after the agent left", async () => {
			const { puzzel, chatHandler, chatHistoryHandler } = createPuzzel({ stored: storedConversation });
			chatHistoryHandler.load.mockImplementation(() => chatHandler.endSession());

			await puzzel.init();

			expect(chatHandler.setFooterContent).toHaveBeenCalledTimes(1);
		});

		it("does not show the buttons when the chat is closed before a conversation started", async () => {
			const isAvailable = jest.fn().mockResolvedValueOnce(true).mockResolvedValue(false);
			const { puzzel, outgoingChatHandler, chatHandler } = createPuzzel({ isAvailable });
			await puzzel.init();

			await getConversationStarter(outgoingChatHandler).ensureConversation();

			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(chatHandler.setFooterContent).not.toHaveBeenCalled();
		});

		it("does not show anything when the template has no buttons", async () => {
			const { puzzel, chatHandler, footerDataManager } = createPuzzel({ stored: storedConversation });
			footerDataManager.getChatEndedContent.mockReturnValue(null);
			await puzzel.init();

			chatHandler.endSession();

			expect(chatHandler.setFooterContent).not.toHaveBeenCalled();
		});

		it.each([["New chat", "[data-js-new-chat]"], ["Clear chat", "[data-js-clear-chat]"]])(
			"removes the buttons on %s",
			async (_label, selector) => {
				const { puzzel, chatHandler } = createPuzzel({ stored: storedConversation });
				await puzzel.init();
				chatHandler.endSession();

				getClickListener(chatHandler, selector)(new Event("click"));

				expect(chatHandler.clearFooterContent).toHaveBeenCalledTimes(1);
				expect(chatHandler.displayFooter).toHaveBeenLastCalledWith(false);
			},
		);
	});

	describe("get PDF", () => {
		beforeEach(() => {
			jest.useFakeTimers({ now: new Date(2026, 11, 7, 14, 30) });
			(downloadFile as jest.Mock).mockClear();
		});

		afterEach(() => {
			jest.useRealTimers();
		});

		it("downloads the conversation's transcript as a PDF named after today's date", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			const pdf = new Blob(["transcript"], { type: "application/pdf" });
			puzzelConversationManager.downloadPdf.mockResolvedValue(pdf);

			getClickListener(chatHandler, "[data-js-get-pdf]")(new Event("click"));
			await jest.runAllTimersAsync();

			expect(puzzelConversationManager.downloadPdf).toHaveBeenCalledTimes(1);
			expect(downloadFile).toHaveBeenCalledWith(pdf, "chat-2026-12-07.pdf");
		});

		it("downloads it only once when clicked again while it is being fetched", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			const listener = getClickListener(chatHandler, "[data-js-get-pdf]");

			listener(new Event("click"));
			listener(new Event("click"));
			await jest.runAllTimersAsync();
			listener(new Event("click"));
			await jest.runAllTimersAsync();

			expect(puzzelConversationManager.downloadPdf).toHaveBeenCalledTimes(2);
			expect(downloadFile).toHaveBeenCalledTimes(2);
		});

		it("does nothing without a conversation, e.g. after it was cleared", async () => {
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel();
			await puzzel.init();

			getClickListener(chatHandler, "[data-js-get-pdf]")(new Event("click"));
			await jest.runAllTimersAsync();

			expect(puzzelConversationManager.downloadPdf).not.toHaveBeenCalled();
			expect(downloadFile).not.toHaveBeenCalled();
		});

		it("logs the error and allows a new try when the PDF could not be fetched", async () => {
			const consoleError = jest.spyOn(console, "error").mockImplementation(() => {});
			const { puzzel, chatHandler, puzzelConversationManager } = createPuzzel({ stored: storedConversation });
			await puzzel.init();
			puzzelConversationManager.downloadPdf.mockRejectedValueOnce(new Error("400 Bad Request"));
			const listener = getClickListener(chatHandler, "[data-js-get-pdf]");

			listener(new Event("click"));
			await jest.runAllTimersAsync();

			expect(downloadFile).not.toHaveBeenCalled();
			expect(consoleError).toHaveBeenCalledWith("Failed to download the conversation as PDF.", expect.any(Error));

			listener(new Event("click"));
			await jest.runAllTimersAsync();

			expect(downloadFile).toHaveBeenCalledTimes(1);
			consoleError.mockRestore();
		});
	});

	describe("mail me", () => {
		const endConversation = async () => {
			const created = createPuzzel({ stored: storedConversation });
			await created.puzzel.init();
			created.chatHandler.endSession();
			created.chatHandler.setFooterContent.mockClear();

			return created;
		};

		const submitMailForm = async (
			{ chatHandler, mailForm }: { chatHandler: { onFormSubmit: jest.Mock }; mailForm: HTMLFormElement },
			email = "visitor@example.com",
		) => {
			(mailForm.querySelector('input[name="email"]') as HTMLInputElement).value = email;
			const call = chatHandler.onFormSubmit.mock.calls.find(([selector]) => selector === "[data-js-mail-form]");
			await call![1](mailForm);
		};

		it("replaces the chat ended buttons with the mail form", async () => {
			const { chatHandler, mailForm } = await endConversation();

			getClickListener(chatHandler, "[data-js-mail-me]")(new Event("click"));

			expect(chatHandler.setFooterContent).toHaveBeenCalledWith(mailForm, true);
			expect(chatHandler.displayFooter).toHaveBeenLastCalledWith(true);
		});

		it("does not show the form without a conversation, e.g. after it was cleared", async () => {
			const { chatHandler } = await endConversation();
			getClickListener(chatHandler, "[data-js-clear-chat]")(new Event("click"));

			getClickListener(chatHandler, "[data-js-mail-me]")(new Event("click"));

			expect(chatHandler.setFooterContent).not.toHaveBeenCalled();
		});

		it("shows the chat ended buttons again when the form is cancelled", async () => {
			const { chatHandler, chatEndedActions } = await endConversation();
			getClickListener(chatHandler, "[data-js-mail-me]")(new Event("click"));

			getClickListener(chatHandler, "[data-js-mail-cancel]")(new Event("click"));

			expect(chatHandler.setFooterContent).toHaveBeenLastCalledWith(chatEndedActions, true);
		});

		it("emails the conversation to the given address, tells the user, and shows the chat ended buttons again", async () => {
			const created = await endConversation();
			const { chatHandler, puzzelConversationManager, chatEndedActions } = created;
			getClickListener(chatHandler, "[data-js-mail-me]")(new Event("click"));

			await submitMailForm(created, "  visitor@example.com ");

			expect(puzzelConversationManager.sendEmail).toHaveBeenCalledWith("visitor@example.com");
			expect(chatHandler.addInfo).toHaveBeenLastCalledWith("Mail sent");
			expect(chatHandler.setFooterContent).toHaveBeenLastCalledWith(chatEndedActions, true);
		});

		it("keeps the form and tells the user when the email could not be sent", async () => {
			const consoleError = jest.spyOn(console, "error").mockImplementation(() => {});
			const created = await endConversation();
			const { chatHandler, puzzelConversationManager, mailForm } = created;
			puzzelConversationManager.sendEmail.mockRejectedValueOnce(new Error("400 Bad Request"));
			getClickListener(chatHandler, "[data-js-mail-me]")(new Event("click"));

			await submitMailForm(created);

			expect(chatHandler.addInfo).toHaveBeenLastCalledWith("Mail not sent");
			expect(chatHandler.setFooterContent).toHaveBeenLastCalledWith(mailForm, true);
			expect(consoleError).toHaveBeenCalledWith("Failed to email the conversation.", expect.any(Error));
			consoleError.mockRestore();
		});

		it("sends it only once when submitted again while it is being sent", async () => {
			const created = await endConversation();
			let resolveSend: () => void = () => {};
			created.puzzelConversationManager.sendEmail.mockImplementationOnce(() => new Promise<void>((resolve) => { resolveSend = resolve; }));

			const first = submitMailForm(created);
			await submitMailForm(created);
			resolveSend();
			await first;

			expect(created.puzzelConversationManager.sendEmail).toHaveBeenCalledTimes(1);
		});

		it("does not send anything without an address", async () => {
			const created = await endConversation();

			await submitMailForm(created, "   ");

			expect(created.puzzelConversationManager.sendEmail).not.toHaveBeenCalled();
		});
	});
});

function getClickListener(chatHandler: { onElementClick: jest.Mock }, selector: string): (event: Event) => void {
	const call = chatHandler.onElementClick.mock.calls.find(([registeredSelector]) => registeredSelector === selector);

	if (!call) {
		throw new Error(`No click listener registered for ${selector}`);
	}

	return call[1];
}

function getConversationStarter(outgoingChatHandler: { register: jest.Mock }): PuzzelConversationStarterInterface {
	return outgoingChatHandler.register.mock.calls[0][0];
}

function createMailForm(): HTMLFormElement {
	const form = document.createElement("form");
	form.setAttribute("data-js-mail-form", "");
	form.innerHTML = '<input type="email" name="email">';
	return form;
}
