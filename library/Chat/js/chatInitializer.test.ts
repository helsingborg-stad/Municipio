import ChatInitializer from "./chatInitializer";
import ActionFactory from "./chat/feature/actions/actionFactory";
import NullChatUiManager from "./chat/feature/ui/nullChatUiManager";

const mockClearActions = jest.fn();
const mockAddMinimize = jest.fn();
const mockAddClear = jest.fn();

jest.mock("./chat/feature/actions/actionFactory", () => {
	return jest.fn().mockImplementation(() => ({
		clearActions: mockClearActions,
		addMinimize: mockAddMinimize,
		addClear: mockAddClear,
	}));
});

const mockPuzzel = { canStart: jest.fn(), init: jest.fn() };
const mockEneo = { init: jest.fn() };
const mockPuzzelCreate = jest.fn();
const mockEneoCreate = jest.fn();

jest.mock("./chat/integration/puzzel/puzzelFactory", () => ({
	__esModule: true,
	default: jest.fn().mockImplementation(() => ({ create: (...args: any[]) => mockPuzzelCreate(...args) })),
}));

jest.mock("./chat/integration/eneo/eneoFactory", () => ({
	__esModule: true,
	default: jest.fn().mockImplementation(() => ({ create: (...args: any[]) => mockEneoCreate(...args) })),
}));

describe("ChatInitializer", () => {
	beforeEach(() => {
		document.body.innerHTML = "";
		jest.clearAllMocks();
	});

	// The null chat shows an error banner when configured assistants all fail.
	const chatBannerMethods = () => ({ setBannerContent: jest.fn(), showBanner: jest.fn(), disable: jest.fn() });

	const createChat = (assistants: Record<string, string>) => {
		const chatElement = document.createElement("div");
		chatElement.dataset.jsChatAssistants = JSON.stringify(assistants);
		chatElement.setAttribute("data-js-municipio-chat-bubble", "1");

		const chatTemplate = document.createElement("template");
		chatTemplate.setAttribute("data-js-municipio-chat-template", "");
		chatElement.appendChild(chatTemplate);

		const actionsContainer = document.createElement("div");
		actionsContainer.setAttribute("data-js-chat-actions", "");
		chatElement.appendChild(actionsContainer);

		document.body.appendChild(chatElement);

		return {
			getElement: jest.fn().mockReturnValue(chatElement),
			...chatBannerMethods(),
		};
	};

	it("does not call action factory clear while falling back", async () => {
		// Arrange
		const chat = createChat({
			broken: "does-not-exist",
			fallback: "null",
		});
		const initializer = new ChatInitializer(chat as any);

		// Act
		const initialized = await initializer.init();

		// Assert
		expect(initialized).toBe(true);
		expect(mockClearActions).toHaveBeenCalledTimes(0);
		expect(ActionFactory).toHaveBeenCalledTimes(1);
	});

	it("does not clear actions when a named integration fails to create", async () => {
		// Arrange
		const chat = createChat({ broken: "does-not-exist" });
		const initializer = new ChatInitializer(chat as any);

		// Act
		const initialized = await initializer.init("broken");

		// Assert
		expect(initialized).toBe(false);
		expect(mockClearActions).toHaveBeenCalledTimes(0);
	});

	it("does not call action factory clear when assistant is already active", async () => {
		// Arrange
		const chat = createChat({ fallback: "null" });
		const initializer = new ChatInitializer(chat as any);

		// Act
		const firstInitialization = await initializer.init("fallback");
		const secondInitialization = await initializer.init("fallback");

		// Assert
		expect(firstInitialization).toBe(true);
		expect(secondInitialization).toBe(true);
		expect(mockClearActions).toHaveBeenCalledTimes(0);
	});

	describe("check on page load", () => {
		beforeEach(() => {
			mockPuzzel.canStart.mockResolvedValue(true);
			mockPuzzel.init.mockImplementation(() => Promise.resolve(mockPuzzel));
			mockEneo.init.mockImplementation(() => Promise.resolve(mockEneo));
			mockPuzzelCreate.mockResolvedValue(mockPuzzel);
			mockEneoCreate.mockResolvedValue(mockEneo);
		});

		it("finds an assistant without setting any of them up", async () => {
			// Arrange
			const initializer = new ChatInitializer(createChat({ noah: "puzzel", ava: "eneo" }) as any);

			// Act
			const available = await initializer.hasAvailableAssistant();

			// Assert
			expect(available).toBe(true);
			expect(mockPuzzel.canStart).toHaveBeenCalledTimes(1);
			expect(mockPuzzel.init).not.toHaveBeenCalled();
			expect(mockEneoCreate).not.toHaveBeenCalled();
		});

		it("falls back to the next assistant, and counts one without a check as able to start", async () => {
			// Arrange
			mockPuzzel.canStart.mockResolvedValue(false);
			const initializer = new ChatInitializer(createChat({ noah: "puzzel", ava: "eneo" }) as any);

			// Act
			const available = await initializer.hasAvailableAssistant();

			// Assert
			expect(available).toBe(true);
			expect(mockEneoCreate).toHaveBeenCalledTimes(1);
			expect(mockEneo.init).not.toHaveBeenCalled();
		});

		it.each([
			["cannot start", () => mockPuzzel.canStart.mockResolvedValue(false)],
			["throws in its check", () => mockPuzzel.canStart.mockRejectedValue(new Error("Network error"))],
			["cannot be created", () => mockPuzzelCreate.mockResolvedValue(false)],
		])("does not count the null chat when the only assistant %s", async (_label, arrange) => {
			// Arrange
			jest.spyOn(console, "warn").mockImplementation(() => {});
			arrange();
			const initializer = new ChatInitializer(createChat({ noah: "puzzel" }) as any);

			// Act
			const available = await initializer.hasAvailableAssistant();

			// Assert
			expect(available).toBe(false);
		});

		it("reuses the checked integration when the chat is opened", async () => {
			// Arrange
			const initializer = new ChatInitializer(createChat({ noah: "puzzel" }) as any);
			await initializer.hasAvailableAssistant();

			// Act
			const initialized = await initializer.init();

			// Assert
			expect(initialized).toBe(true);
			expect(mockPuzzelCreate).toHaveBeenCalledTimes(1);
			expect(mockPuzzel.init).toHaveBeenCalledTimes(1);
			expect(ActionFactory).toHaveBeenCalledTimes(1);
		});

		it("falls back on open when the checked assistant can no longer start", async () => {
			// Arrange
			mockPuzzel.init.mockResolvedValue(false);
			const initializer = new ChatInitializer(createChat({ noah: "puzzel", ava: "eneo" }) as any);
			await initializer.hasAvailableAssistant();

			// Act
			const initialized = await initializer.init();

			// Assert
			expect(initialized).toBe(true);
			expect(mockEneo.init).toHaveBeenCalledTimes(1);
		});
	});

	describe("chat without header (e.g. the chat block)", () => {
		const createHeadlessChat = (assistants: Record<string, string>) => {
			const chatElement = document.createElement("div");
			chatElement.dataset.jsChatAssistants = JSON.stringify(assistants);
			document.body.appendChild(chatElement);

			return { getElement: jest.fn().mockReturnValue(chatElement), ...chatBannerMethods() };
		};

		it("does not add actions to the chat input's actions bar", async () => {
			// Arrange
			const chat = createHeadlessChat({ fallback: "null" });
			const inputActions = document.createElement("div");
			inputActions.setAttribute("data-js-chat-actions", "");
			const template = document.createElement("template");
			template.setAttribute("data-js-municipio-chat-template", "");
			chat.getElement().append(inputActions, template);
			const initializer = new ChatInitializer(chat as any);

			// Act
			await initializer.init();

			// Assert
			expect(ActionFactory).not.toHaveBeenCalled();
		});

		it("still initializes an integration instead of giving up", async () => {
			// Arrange
			const initializer = new ChatInitializer(createHeadlessChat({ fallback: "null" }) as any);

			// Act
			const initialized = await initializer.init();

			// Assert
			expect(initialized).toBe(true);
			expect(ActionFactory).not.toHaveBeenCalled();
		});

		it("gives the integration a no-op UI manager", async () => {
			// Arrange
			const chat = createHeadlessChat({ myassistant: "null" });
			const initializer = new ChatInitializer(chat as any);
			const createSpy = jest.spyOn(
				(await import("./chat/integration/null/nullFactory")).default.prototype,
				"create",
			);

			// Act
			await initializer.init();

			// Assert
			expect(createSpy).toHaveBeenCalledWith(chat, expect.any(NullChatUiManager), "myassistant", null);
		});
	});
});
