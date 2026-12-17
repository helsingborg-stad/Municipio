import PuzzelOutgoingChatHandler from "./puzzelOutgoingChatHandler";

describe("PuzzelOutgoingChatHandler", () => {
	const createDependencies = ({ hasConversation = true, ensureConversation = jest.fn().mockResolvedValue(true) } = {}) => {
		let messageListener: (message: any) => Promise<void> | void = () => {};
		let typingListener: () => void = () => {};
		const chatHandler = {
			onBeforeMessageAdded: jest.fn((listener) => { messageListener = listener; }),
			onTyping: jest.fn((listener) => { typingListener = listener; }),
			markMessageFailed: jest.fn(),
		};
		const conversationManager = {
			sendUserMessage: jest.fn().mockResolvedValue(undefined),
			sendUserTypingEvent: jest.fn().mockResolvedValue(undefined),
		};
		const conversationStarter = {
			hasConversation: jest.fn().mockReturnValue(hasConversation),
			ensureConversation,
		};
		const handler = new PuzzelOutgoingChatHandler(chatHandler as any, conversationManager as any);

		return {
			chatHandler,
			conversationManager,
			conversationStarter,
			register: () => handler.register(conversationStarter),
			emitMessage: (message: any) => messageListener(message),
			emitTyping: () => typingListener(),
		};
	};

	const createMessage = (content: string, isReply = false) => ({
		getIsReply: () => isReply,
		getContent: () => content,
	});

	it("makes sure there is a conversation before sending a user message", async () => {
		// Arrange
		const { conversationManager, conversationStarter, register, emitMessage } = createDependencies();
		register();

		// Act
		await emitMessage(createMessage("Hello"));

		// Assert
		expect(conversationStarter.ensureConversation).toHaveBeenCalledTimes(1);
		expect(conversationManager.sendUserMessage).toHaveBeenCalledWith("Hello");
		expect(conversationStarter.ensureConversation.mock.invocationCallOrder[0])
			.toBeLessThan(conversationManager.sendUserMessage.mock.invocationCallOrder[0]);
	});

	it("does not send the message, and marks it as not sent, when no conversation could be started", async () => {
		// Arrange
		const { chatHandler, conversationManager, register, emitMessage } = createDependencies({
			ensureConversation: jest.fn().mockResolvedValue(false),
		});
		register();
		const message = createMessage("Hello");

		// Act
		await emitMessage(message);

		// Assert
		expect(conversationManager.sendUserMessage).not.toHaveBeenCalled();
		expect(chatHandler.markMessageFailed).toHaveBeenCalledWith(message);
	});

	it.each([
		["sending fails", (deps: ReturnType<typeof createDependencies>) => deps.conversationManager.sendUserMessage.mockRejectedValueOnce(new Error("Network error"))],
		["starting the conversation throws", (deps: ReturnType<typeof createDependencies>) => deps.conversationStarter.ensureConversation.mockRejectedValueOnce(new Error("Network error"))],
	])("marks the message as not sent, and logs instead of throwing, when %s", async (_label, arrange) => {
		// Arrange
		const consoleError = jest.spyOn(console, "error").mockImplementation(() => {});
		const deps = createDependencies();
		arrange(deps);
		deps.register();
		const message = createMessage("Hello");

		// Act / Assert
		await expect(deps.emitMessage(message)).resolves.toBeUndefined();
		expect(deps.chatHandler.markMessageFailed).toHaveBeenCalledWith(message);
		expect(consoleError).toHaveBeenCalled();
		consoleError.mockRestore();
	});

	it("does not mark a message that was sent", async () => {
		// Arrange
		const { chatHandler, register, emitMessage } = createDependencies();
		register();

		// Act
		await emitMessage(createMessage("Hello"));

		// Assert
		expect(chatHandler.markMessageFailed).not.toHaveBeenCalled();
	});

	it.each([
		["replies", createMessage("Agent reply", true)],
		["empty messages", createMessage("")],
		["whitespace messages", createMessage("   ")],
	])("does not start a conversation or send %s", async (_label, message) => {
		// Arrange
		const { conversationManager, conversationStarter, register, emitMessage } = createDependencies();
		register();

		// Act
		await emitMessage(message);

		// Assert
		expect(conversationStarter.ensureConversation).not.toHaveBeenCalled();
		expect(conversationManager.sendUserMessage).not.toHaveBeenCalled();
	});

	it("sends a typing event when the user types during a conversation", () => {
		// Arrange
		const { conversationManager, register, emitTyping } = createDependencies();
		register();

		// Act
		emitTyping();

		// Assert
		expect(conversationManager.sendUserTypingEvent).toHaveBeenCalledTimes(1);
	});

	it("does not send typing events before the conversation has started", () => {
		// Arrange
		const { conversationManager, conversationStarter, register, emitTyping } = createDependencies({ hasConversation: false });
		register();

		// Act
		emitTyping();

		// Assert
		expect(conversationManager.sendUserTypingEvent).not.toHaveBeenCalled();
		expect(conversationStarter.ensureConversation).not.toHaveBeenCalled();
	});

	it("registers listeners only once", () => {
		// Arrange
		const { chatHandler, register } = createDependencies();

		// Act
		register();
		register();

		// Assert
		expect(chatHandler.onBeforeMessageAdded).toHaveBeenCalledTimes(1);
		expect(chatHandler.onTyping).toHaveBeenCalledTimes(1);
	});
});
