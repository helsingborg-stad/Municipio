import PuzzelChatStatusHandler from "./puzzelChatStatusHandler";
import { PUZZEL_CHAT_STATUS } from "../enums";

describe("PuzzelChatStatusHandler", () => {
	const createChatHandler = (sessionEnded = false) => ({
		setBannerContent: jest.fn(),
		displayBanner: jest.fn(),
		endSession: jest.fn(),
		enable: jest.fn(),
		isSessionEnded: jest.fn().mockReturnValue(sessionEnded),
	});

	const bannerDataManager = {
		getQueueBannerContent: (position: number) => `Queue position: ${position}`,
		getAgentLeftContent: () => "Inactive",
		getUserLeftContent: () => "User left",
		getErrorBannerContent: () => "Error",
		getNewChatButton: () => document.createTextNode(""),
		getClearChatButton: () => document.createTextNode(""),
	};

	const createHandler = (sessionEnded = false) => {
		const chatHandler = createChatHandler(sessionEnded);
		const handler = new PuzzelChatStatusHandler(chatHandler as any, {} as any, bannerDataManager as any);
		return { chatHandler, handler };
	};

	it("returns null status for empty or missing status lists", () => {
		// Arrange
		const { handler } = createHandler();

		// Act / Assert
		expect(handler.getStatus([])).toBeNull();
		expect(handler.getStatus(null as any)).toBeNull();
		expect(handler.getCurrentStatus([])).toBeNull();
	});

	it("returns the last status in the list", () => {
		// Arrange
		const { handler } = createHandler();
		const statuses = [{ status: "InQueue", queuePosition: 3 }, { status: "Connected" }];

		// Act
		const status = handler.getStatus(statuses as any);
		const currentStatus = handler.getCurrentStatus(statuses as any);

		// Assert
		expect(status).toBe(statuses[1]);
		expect(currentStatus).toBe("Connected");
	});

	it.each([
		["in queue with position", [{ status: "InQueue", queuePosition: 4 }], 4],
		["in queue without position", [{ status: "InQueue", queuePosition: 0 }], null],
		["connected", [{ status: "Connected", queuePosition: 4 }], null],
		["empty", [], null],
	])("getQueuePosition returns the position only when %s", (_label, statuses, expected) => {
		// Arrange
		const { handler } = createHandler();

		// Act
		const result = handler.getQueuePosition(statuses as any);

		// Assert
		expect(result).toBe(expected);
	});

	it.each([PUZZEL_CHAT_STATUS.DISCONNECTED, PUZZEL_CHAT_STATUS.FAILURE])(
		"shows inactive banner and disables chat on %s",
		(status) => {
			// Arrange
			const { chatHandler, handler } = createHandler();

			// Act
			handler.handleStatusEvent({ status } as any);

			// Assert
			expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Inactive");
			expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
			expect(chatHandler.endSession).toHaveBeenCalledTimes(1);
			expect(chatHandler.enable).not.toHaveBeenCalled();
		},
	);

	it("shows queue position banner and enables chat when in queue", () => {
		// Arrange
		const { chatHandler, handler } = createHandler();

		// Act
		handler.handleStatusEvent({ status: PUZZEL_CHAT_STATUS.IN_QUEUE, queuePosition: 5 } as any);

		// Assert
		expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Queue position: 5");
		expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
		expect(chatHandler.enable).toHaveBeenCalledTimes(1);
	});

	it("shows queue position 1 when allocated", () => {
		// Arrange
		const { chatHandler, handler } = createHandler();

		// Act
		handler.handleStatusEvent({ status: PUZZEL_CHAT_STATUS.ALLOCATED, queuePosition: 9 } as any);

		// Assert
		expect(chatHandler.setBannerContent).toHaveBeenCalledWith("Queue position: 1");
		expect(chatHandler.displayBanner).toHaveBeenCalledWith(true);
		expect(chatHandler.enable).toHaveBeenCalledTimes(1);
	});

	it("hides the banner and enables chat when connected", () => {
		// Arrange
		const { chatHandler, handler } = createHandler();

		// Act
		handler.handleStatusEvent({ status: PUZZEL_CHAT_STATUS.CONNECTED } as any);

		// Assert
		expect(chatHandler.displayBanner).toHaveBeenCalledWith(false);
		expect(chatHandler.enable).toHaveBeenCalledTimes(1);
		expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
	});

	it.each([[null], [{ status: "Unknown" }]])("does nothing for %p", (status) => {
		// Arrange
		const { chatHandler, handler } = createHandler();

		// Act
		handler.handleStatusEvent(status as any);

		// Assert
		const { isSessionEnded, ...sideEffects } = chatHandler;
		Object.values(sideEffects).forEach((fn) => expect(fn).not.toHaveBeenCalled());
	});

	it.each([
		PUZZEL_CHAT_STATUS.CONNECTED,
		PUZZEL_CHAT_STATUS.IN_QUEUE,
		PUZZEL_CHAT_STATUS.ALLOCATED,
		PUZZEL_CHAT_STATUS.DISCONNECTED,
	])("ignores %s once the conversation has ended, keeping its banner", (status) => {
		// Arrange
		const { chatHandler, handler } = createHandler(true);

		// Act
		handler.handleStatusEvent({ status, queuePosition: 2 } as any);

		// Assert
		expect(chatHandler.displayBanner).not.toHaveBeenCalled();
		expect(chatHandler.setBannerContent).not.toHaveBeenCalled();
		expect(chatHandler.enable).not.toHaveBeenCalled();
		expect(chatHandler.endSession).not.toHaveBeenCalled();
	});
});
