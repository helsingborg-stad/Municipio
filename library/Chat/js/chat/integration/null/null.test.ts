import Null from "./null";

describe("Null", () => {
	afterEach(() => {
		document.body.innerHTML = "";
	});

	const createUiManager = () => ({ clearActions: jest.fn(), addMinimizeAction: jest.fn(), setTitle: jest.fn(), setAvatar: jest.fn() });

	const createChat = (chatElement: HTMLElement | null) => ({
		getElement: () => chatElement,
		setBannerContent: jest.fn(),
		showBanner: jest.fn(),
		disable: jest.fn(),
	});

	describe("when assistants are configured, so they all failed to start", () => {
		const renderGlobalChat = (assistants: string) => {
		const renderGlobalChat = (assistants: string, attributes = "") => {
			document.body.innerHTML = `
				<button data-js-municipio-chat-bubble-trigger popovertarget="chat-global-root" id="global-trigger"></button>
				<div id="chat-global-root" popover>
					<div id="chat" data-js-chat-assistants='${assistants}' ${attributes}></div>
				</div>
			`;
			return document.getElementById("chat");
		};

		it("keeps the chat and bubble and shows a locked error banner", async () => {
			// Arrange
			const chat = createChat(renderGlobalChat('{"noah":"puzzel","ava":"eneo"}'));
			const uiManager = createUiManager();
			const nullIntegration = new Null(chat as any, uiManager as any);

			// Act
			const result = await nullIntegration.init();

			// Assert
			expect(result).toBe(nullIntegration);
			expect(document.getElementById("chat-global-root")).not.toBeNull();
			expect(document.getElementById("global-trigger")).not.toBeNull();
			expect(uiManager.clearActions).toHaveBeenCalledTimes(1);
			expect(uiManager.addMinimizeAction).toHaveBeenCalledTimes(1);
			expect(chat.setBannerContent.mock.calls[0][0].textContent).toBe("Something went wrong, please try again later");
			expect(chat.showBanner).toHaveBeenCalledTimes(1);
			expect(chat.disable).toHaveBeenCalledTimes(1);
		});

		it("shows the first assistant's name and avatar as the heading", async () => {
			// Arrange
			const chat = createChat(renderGlobalChat(
				'{"noah":"puzzel","ava":"eneo"}',
				'data-js-chat-noah-name="Noah" data-js-chat-noah-avatar="https://example.com/noah.png" data-js-chat-ava-name="Ava"',
			));
			const uiManager = createUiManager();

			// Act
			await new Null(chat as any, uiManager as any).init();

			// Assert
			expect(uiManager.setTitle).toHaveBeenCalledWith("Noah");
			expect(uiManager.setAvatar).toHaveBeenCalledWith("https://example.com/noah.png");
		});

		it("uses the default avatar and keeps the title when the assistant has no avatar or name", async () => {
			// Arrange
			const chat = createChat(renderGlobalChat('{"noah":"puzzel"}'));
			const uiManager = createUiManager();

			// Act
			await new Null(chat as any, uiManager as any).init();

			// Assert
			expect(uiManager.setTitle).not.toHaveBeenCalled();
			expect(uiManager.setAvatar).toHaveBeenCalledWith(null);
		});

		it("uses the localized error message", async () => {
			// Arrange
			(globalThis as any).municipioChatLocale = { errorMessage: "Något gick fel" };
			const chat = createChat(renderGlobalChat('{"noah":"puzzel"}'));

			// Act
			await new Null(chat as any, createUiManager() as any).init();

			// Assert
			expect(chat.setBannerContent.mock.calls[0][0].textContent).toBe("Något gick fel");
			delete (globalThis as any).municipioChatLocale;
		});

		it.each([["an empty list", "[]"], ["an empty object", "{}"], ["invalid JSON", "{"]])(
			"removes the chat when the assistants attribute is %s",
			async (_label, assistants) => {
				// Arrange
				const chat = createChat(renderGlobalChat(assistants));

				// Act
				await new Null(chat as any, createUiManager() as any).init();

				// Assert
				expect(document.getElementById("chat-global-root")).toBeNull();
				expect(document.getElementById("global-trigger")).toBeNull();
				expect(chat.showBanner).not.toHaveBeenCalled();
			},
		);
	});

	it("clears actions and removes the popover and its bubble trigger", async () => {
		// Arrange
		document.body.innerHTML = `
			<button data-js-municipio-chat-bubble-trigger popovertarget="chat-global-root"></button>
			<button data-js-municipio-chat-bubble-trigger popovertarget="other-root" id="other-trigger"></button>
			<div id="chat-global-root" popover>
				<div data-js-municipio-chat-wrapper>
					<div id="chat"></div>
				</div>
			</div>
		`;
		const chatElement = document.getElementById("chat");
		const uiManager = createUiManager();
		const nullIntegration = new Null({ getElement: () => chatElement } as any, uiManager as any);

		// Act
		const result = await nullIntegration.init();

		// Assert
		expect(result).toBe(nullIntegration);
		expect(uiManager.clearActions).toHaveBeenCalledTimes(1);
		expect(document.getElementById("chat-global-root")).toBeNull();
		expect(document.querySelector('[popovertarget="chat-global-root"]')).toBeNull();
		expect(document.getElementById("other-trigger")).not.toBeNull();
	});

	it("uses the closest popover element id to find the bubble trigger", async () => {
		// Arrange
		document.body.innerHTML = `
			<button data-js-municipio-chat-bubble-trigger popovertarget="custom-popover"></button>
			<button data-js-municipio-chat-bubble-trigger popovertarget="chat-global-root" id="global-trigger"></button>
			<div id="custom-popover" popover>
				<div id="chat"></div>
			</div>
		`;
		const chatElement = document.getElementById("chat");
		const nullIntegration = new Null({ getElement: () => chatElement } as any, createUiManager() as any);

		// Act
		await nullIntegration.init();

		// Assert
		expect(document.getElementById("custom-popover")).toBeNull();
		expect(document.querySelector('[popovertarget="custom-popover"]')).toBeNull();
		expect(document.getElementById("global-trigger")).not.toBeNull();
	});

	it("removes the chat wrapper when the chat is not inside a popover", async () => {
		// Arrange
		document.body.innerHTML = `
			<section id="page">
				<div data-js-municipio-chat-wrapper id="wrapper">
					<div id="chat"></div>
				</div>
			</section>
		`;
		const chatElement = document.getElementById("chat");
		const nullIntegration = new Null({ getElement: () => chatElement } as any, createUiManager() as any);

		// Act
		await nullIntegration.init();

		// Assert
		expect(document.getElementById("wrapper")).toBeNull();
		expect(document.getElementById("chat")).toBeNull();
		expect(document.getElementById("page")).not.toBeNull();
	});

	it("does not remove the global bubble button when the chat is not inside a popover", async () => {
		// Arrange
		document.body.innerHTML = `
			<button data-js-municipio-chat-bubble-trigger popovertarget="chat-global-root" id="global-trigger"></button>
			<div id="chat-global-root" popover></div>
			<section id="page">
				<div data-js-municipio-chat-wrapper id="wrapper">
					<div id="chat"></div>
				</div>
			</section>
		`;
		const chatElement = document.getElementById("chat");
		const nullIntegration = new Null({ getElement: () => chatElement } as any, createUiManager() as any);

		// Act
		await nullIntegration.init();

		// Assert
		expect(document.getElementById("chat")).toBeNull();
		expect(document.getElementById("global-trigger")).not.toBeNull();
		expect(document.getElementById("chat-global-root")).not.toBeNull();
	});

	it("removes only the chat element when there is no wrapper or popover", async () => {
		// Arrange
		document.body.innerHTML = `<div id="container"><div id="chat"></div></div>`;
		const chatElement = document.getElementById("chat");
		const nullIntegration = new Null({ getElement: () => chatElement } as any, createUiManager() as any);

		// Act
		await nullIntegration.init();

		// Assert
		expect(document.getElementById("chat")).toBeNull();
		expect(document.getElementById("container")).not.toBeNull();
	});

	it("resolves without throwing when the chat has no element", async () => {
		// Arrange
		const uiManager = createUiManager();
		const nullIntegration = new Null({ getElement: () => null } as any, uiManager as any);

		// Act
		const result = await nullIntegration.init();

		// Assert
		expect(result).toBe(nullIntegration);
		expect(uiManager.clearActions).toHaveBeenCalledTimes(1);
	});
});
