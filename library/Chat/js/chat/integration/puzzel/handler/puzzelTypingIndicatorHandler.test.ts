import PuzzelTypingIndicatorHandler from "./puzzelTypingIndicatorHandler";

describe("PuzzelTypingIndicatorHandler", () => {
	const typingEvent = { senderRole: "agent", type: "typingEvent" } as any;

	const createChatHandler = () => ({
		showTypingIndicator: jest.fn(),
		hideTypingIndicator: jest.fn(),
	});

	beforeEach(() => {
		jest.useFakeTimers();
	});

	afterEach(() => {
		jest.clearAllTimers();
		jest.useRealTimers();
	});

	it.each([
		["null data", null],
		["visitor typing", { senderRole: "visitor", type: "typingEvent" }],
		["agent non-typing event", { senderRole: "agent", type: "participantJoinEvent" }],
	])("ignores %s", (_label, data) => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);

		// Act
		const result = handler.handleMetaDataEvent(data as any);

		// Assert
		expect(result).toBe(false);
		expect(chatHandler.showTypingIndicator).not.toHaveBeenCalled();
	});

	it("shows the typing indicator once for repeated agent typing events", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);

		// Act
		const first = handler.handleMetaDataEvent(typingEvent);
		const second = handler.handleMetaDataEvent(typingEvent);

		// Assert
		expect(first).toBe(true);
		expect(second).toBe(true);
		expect(chatHandler.showTypingIndicator).toHaveBeenCalledTimes(1);
	});

	it("hides the typing indicator after 7 seconds without typing events", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);
		handler.handleMetaDataEvent(typingEvent);

		// Act
		jest.advanceTimersByTime(6999);
		const hiddenBeforeTimeout = chatHandler.hideTypingIndicator.mock.calls.length;
		jest.advanceTimersByTime(1);

		// Assert
		expect(hiddenBeforeTimeout).toBe(0);
		expect(chatHandler.hideTypingIndicator).toHaveBeenCalledTimes(1);
	});

	it("restarts the timeout when another typing event arrives", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);
		handler.handleMetaDataEvent(typingEvent);
		jest.advanceTimersByTime(5000);

		// Act
		handler.handleMetaDataEvent(typingEvent);
		jest.advanceTimersByTime(5000);
		const hiddenAfterRestart = chatHandler.hideTypingIndicator.mock.calls.length;
		jest.advanceTimersByTime(2000);

		// Assert
		expect(hiddenAfterRestart).toBe(0);
		expect(chatHandler.hideTypingIndicator).toHaveBeenCalledTimes(1);
	});

	it("shows the typing indicator again after the previous one timed out", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);
		handler.handleMetaDataEvent(typingEvent);
		jest.advanceTimersByTime(7000);

		// Act
		handler.handleMetaDataEvent(typingEvent);

		// Assert
		expect(chatHandler.showTypingIndicator).toHaveBeenCalledTimes(2);
	});

	it("hides the typing indicator and cancels the timeout on clearTypingState", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);
		handler.handleMetaDataEvent(typingEvent);

		// Act
		handler.clearTypingState();
		jest.advanceTimersByTime(10000);

		// Assert
		expect(chatHandler.hideTypingIndicator).toHaveBeenCalledTimes(1);
	});

	it("does nothing on clearTypingState when not typing", () => {
		// Arrange
		const chatHandler = createChatHandler();
		const handler = new PuzzelTypingIndicatorHandler(chatHandler as any);

		// Act
		handler.clearTypingState();

		// Assert
		expect(chatHandler.hideTypingIndicator).not.toHaveBeenCalled();
	});
});
