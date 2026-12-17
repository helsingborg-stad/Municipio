import InfoDataManager from "../infoDataManager";
import BannerDataManager from "../bannerDataManager";
import PuzzelChatHistoryHandler from "./puzzelChatHistoryHandler";
import ChatHandler from "./chatHandler";
import PuzzelChatStatusHandler from "./puzzelChatStatusHandler";
import PuzzelAgentJoinedHandler from "./puzzelAgentJoinedHandler";
import { PUZZEL_CHAT_STATUS } from "../enums";

describe("PuzzelChatHistoryHandler", () => {
	const createTitleHandler = () => ({ setAgentName: jest.fn(), clearAgentName: jest.fn(), showTitle: jest.fn() });

	const createChatHandler = () => {
		const calls: Array<[string, ...unknown[]]> = [];
		return {
			calls,
			addMessage: jest.fn((...args: unknown[]) => calls.push(["addMessage", ...args])),
			addInfo: jest.fn((...args: unknown[]) => calls.push(["addInfo", ...args])),
			endSession: jest.fn(),
			setBannerContent: jest.fn(),
			displayBanner: jest.fn(),
		};
	};

	it("merges conversation and metadata events in chronological order", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), createTitleHandler());
		const conversationEvents = [
			{ type: "chat", senderRole: "visitor", message: "Hi", createdAt: "2024-01-01T10:00:00Z" },
			{ type: "chat", senderRole: "agent", message: "Hello", createdAt: "2024-01-01T10:02:00Z" },
		];
		const metaDataEvents = [
			{ type: "participantJoinEvent", senderRole: "agent", createdAt: "2024-01-01T10:01:00Z" },
		];

		// Act
		handler.load(conversationEvents as any, metaDataEvents as any);

		// Assert
		expect(chatHandler.calls).toEqual([
			["addMessage", "Hi", false],
			["addInfo", "Agent has joined the chat"],
			["addMessage", "Hello", true],
		]);
	});

	it("filters visitor joins and typing events while retaining participant leaves", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), createTitleHandler());
		const metaDataEvents = [
			{ type: "participantJoinEvent", senderRole: "visitor", createdAt: "2024-01-01T10:00:00Z" },
			{ type: "typingEvent", senderRole: "agent", createdAt: "2024-01-01T10:01:00Z" },
			{ type: "typingEvent", senderRole: "visitor", createdAt: "2024-01-01T10:01:30Z" },
			{ type: "participantLeaveEvent", senderRole: "agent", createdAt: "2024-01-01T10:02:00Z" },
			{ type: "participantLeaveEvent", senderRole: "visitor", createdAt: "2024-01-01T10:03:00Z" },
		];

		// Act
		handler.load([], metaDataEvents as any);

		// Assert
		expect(chatHandler.calls).toEqual([
			["addInfo", "Agent has left the chat"],
			["addInfo", "User has left the chat"],
		]);
		expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
	});

	it("restores the user-left message after the agent joined message", () => {
		// Arrange
		const chat = { addInfo: jest.fn(), addMessage: jest.fn(), disable: jest.fn(), enable: jest.fn(), setBannerContent: jest.fn(), showBanner: jest.fn(), hideBanner: jest.fn() };
		const handler = new PuzzelChatHistoryHandler(new ChatHandler(chat), new InfoDataManager(), new BannerDataManager(), createTitleHandler());
		const metaDataEvents = [
			{ type: "participantLeaveEvent", senderRole: "visitor", createdAt: "2024-01-01T10:03:00Z" },
			{ type: "participantJoinEvent", senderRole: "visitor", createdAt: "2024-01-01T10:00:00Z" },
			{ type: "participantJoinEvent", senderRole: "agent", createdAt: "2024-01-01T10:01:00Z" },
			{ type: "typingEvent", senderRole: "visitor", createdAt: "2024-01-01T10:02:00Z" },
		];

		// Act
		handler.load([], metaDataEvents as any);

		// Assert
		expect(chat.addInfo.mock.calls).toEqual([
			["Agent has joined the chat"],
			["User has left the chat"],
		]);
		expect(chat.disable).toHaveBeenCalledTimes(1);
	});

	it.each(["agent", "visitor"])("keeps chat disabled after a restored %s leave and later join or status", (role) => {
		// Arrange
		const chat = { addInfo: jest.fn(), addMessage: jest.fn(), disable: jest.fn(), enable: jest.fn(), hideBanner: jest.fn(), showBanner: jest.fn(), setBannerContent: jest.fn() };
		const chatHandler = new ChatHandler(chat);
		const handler = new PuzzelChatHistoryHandler(chatHandler, new InfoDataManager(), new BannerDataManager(), createTitleHandler());
		const statusHandler = new PuzzelChatStatusHandler(chatHandler, {} as any, new BannerDataManager());
		const joinedHandler = new PuzzelAgentJoinedHandler(chatHandler, new InfoDataManager(), createTitleHandler());

		// Act
		handler.load([], [{ type: "participantLeaveEvent", senderRole: role, createdAt: "2024-01-01T10:00:00Z" }] as any);
		statusHandler.handleStatusEvent({ status: PUZZEL_CHAT_STATUS.CONNECTED } as any);
		statusHandler.handleStatusEvent({ status: PUZZEL_CHAT_STATUS.IN_QUEUE, queuePosition: 1 } as any);
		joinedHandler.handleMetaDataEvent({ type: "participantJoinEvent", senderRole: "agent" } as any);

		// Assert
		expect(chat.disable).toHaveBeenCalledTimes(1);
		expect(chat.enable).not.toHaveBeenCalled();
	});

	it("keeps the user left banner on reload although Puzzel still reports the conversation as Connected", () => {
		// Arrange
		const chat = { addInfo: jest.fn(), addMessage: jest.fn(), disable: jest.fn(), enable: jest.fn(), hideBanner: jest.fn(), showBanner: jest.fn(), setBannerContent: jest.fn() };
		const chatHandler = new ChatHandler(chat);
		const handler = new PuzzelChatHistoryHandler(chatHandler, new InfoDataManager(), new BannerDataManager(), createTitleHandler());
		const statusHandler = new PuzzelChatStatusHandler(chatHandler, {} as any, new BannerDataManager());

		// Act
		handler.load([], [{ type: "participantLeaveEvent", senderRole: "visitor", createdAt: "2024-01-01T10:00:00Z" }] as any);
		statusHandler.handleStatusEvent({ status: PUZZEL_CHAT_STATUS.CONNECTED } as any);

		// Assert
		expect(chat.showBanner).toHaveBeenCalledTimes(1);
		expect(chat.hideBanner).not.toHaveBeenCalled();
		expect(chat.setBannerContent.mock.calls[0][0].textContent).toBe("You have left and the chat is now inactive");
	});

	it("shows the user left banner when the user has left the conversation", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), createTitleHandler());

		// Act
		handler.load([], [{ type: "participantLeaveEvent", senderRole: "visitor", createdAt: "2024-01-01T10:00:00Z" }] as any);

		// Assert
		expect(chatHandler.setBannerContent).toHaveBeenCalledTimes(1);
		expect(chatHandler.setBannerContent.mock.calls[0][0].textContent).toBe("You have left and the chat is now inactive");
		expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
	});

	it.each([
		["only the agent left", [{ type: "participantLeaveEvent", senderRole: "agent", createdAt: "2024-01-01T10:00:00Z" }]],
		["nobody left", [{ type: "participantJoinEvent", senderRole: "agent", createdAt: "2024-01-01T10:00:00Z" }]],
	])("does not show the user left banner when %s", (_label, metaDataEvents) => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), createTitleHandler());

		// Act
		handler.load([], metaDataEvents as any);

		// Assert
		expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
		expect(chatHandler.displayBanner).not.toHaveBeenCalled();
	});

	it("uses an empty string for chat events without a string message", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), createTitleHandler());

		// Act
		handler.load([{ type: "chat", senderRole: "agent", message: null, createdAt: "2024-01-01T10:00:00Z" }] as any, []);

		// Assert
		expect(chatHandler.addMessage).toHaveBeenCalledWith("", true);
	});

	it("adds info for non-chat conversation events", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), createTitleHandler());

		// Act
		handler.load([{ type: "participantLeaveEvent", senderRole: "agent", createdAt: "2024-01-01T10:00:00Z" }] as any, []);

		// Assert
		expect(chatHandler.addMessage).not.toHaveBeenCalled();
		expect(chatHandler.addInfo).toHaveBeenCalledWith("Agent has left the chat");
	});

	it("names the agent in the info and shows the last agent who joined as the title", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const titleHandler = createTitleHandler();
		const handler = new PuzzelChatHistoryHandler(chatHandler as any, new InfoDataManager(), new BannerDataManager(), titleHandler);
		const metaDataEvents = [
			{ type: "participantJoinEvent", senderRole: "agent", senderName: "Lisa", createdAt: "2024-01-01T10:03:00Z" },
			{ type: "participantJoinEvent", senderRole: "agent", senderName: "Dennis", createdAt: "2024-01-01T10:01:00Z" },
			{ type: "participantLeaveEvent", senderRole: "agent", senderName: "Dennis", createdAt: "2024-01-01T10:02:00Z" },
		];

		// Act
		handler.load([], metaDataEvents as any);

		// Assert
		expect(chatHandler.calls).toEqual([
			["addInfo", "Dennis has joined the chat"],
			["addInfo", "Dennis has left the chat"],
			["addInfo", "Lisa has joined the chat"],
		]);
		expect(titleHandler.setAgentName.mock.calls).toEqual([["Dennis"], ["Lisa"]]);
	});

	it("does not take a visitor's name as the title", () => {
		// Arrange
		const titleHandler = createTitleHandler();
		const handler = new PuzzelChatHistoryHandler(createChatHandler() as any, new InfoDataManager(), new BannerDataManager(), titleHandler);

		// Act
		handler.load([], [{ type: "participantJoinEvent", senderRole: "visitor", senderName: "Visitor", createdAt: "2024-01-01T10:00:00Z" }] as any);

		// Assert
		expect(titleHandler.setAgentName).not.toHaveBeenCalled();
	});
});
