import BannerDataManager from "./bannerDataManager";

describe("BannerDataManager", () => {
	const setLocale = (value: unknown) => {
		Object.defineProperty(globalThis, "municipioChatLocale", { value, configurable: true, writable: true });
	};

	const createTemplate = () => {
		const template = document.createElement("template");
		template.innerHTML = `<button data-js-new-chat>New chat</button><button data-js-clear-chat>Clear chat</button>`;
		return template;
	};

	afterEach(() => {
		delete (globalThis as any).municipioChatLocale;
	});

	it("uses fallback strings when no locale is defined", () => {
		// Arrange
		const manager = new BannerDataManager();

		// Act / Assert
		expect(manager.getQueueBannerContent(3).textContent).toBe("Queue position: 3");
		expect(manager.getAgentLeftContent().textContent).toBe("The agent has left and the chat is now inactive");
		expect(manager.getUserLeftContent().textContent).toBe("You have left and the chat is now inactive");
		expect(manager.getErrorBannerContent().textContent).toBe("Something went wrong, please try again later");
		expect(manager.getChatClosedBannerContent().textContent).toBe("The chat is closed right now, please try again later");
	});

	it("uses localized strings when available", () => {
		// Arrange
		setLocale({ queuePosition: "Köplats", agentLeftChatInactive: "Inaktiv", userLeftChatInactive: "Du har lämnat", errorMessage: "Något gick fel", chatClosed: "Chatten är stängd" });
		const manager = new BannerDataManager();

		// Act / Assert
		expect(manager.getQueueBannerContent(2).textContent).toBe("Köplats: 2");
		expect(manager.getAgentLeftContent().textContent).toBe("Inaktiv");
		expect(manager.getUserLeftContent().textContent).toBe("Du har lämnat");
		expect(manager.getErrorBannerContent().textContent).toBe("Något gick fel");
		expect(manager.getChatClosedBannerContent().textContent).toBe("Chatten är stängd");
	});

	it("falls back when a localized string is empty", () => {
		// Arrange
		setLocale({ queuePosition: "" });
		const manager = new BannerDataManager();

		// Act / Assert
		expect(manager.getQueueBannerContent(1).textContent).toBe("Queue position: 1");
	});

	it("adds the new chat and clear chat buttons from the template to the agent left banner", () => {
		// Arrange
		const template = createTemplate();
		const manager = new BannerDataManager(template);

		// Act
		const banner = manager.getAgentLeftContent() as DocumentFragment;

		// Assert
		expect(banner.textContent).toBe("The agent has left and the chat is now inactiveNew chatClear chat");
		expect(banner.querySelector("[data-js-new-chat]")).not.toBeNull();
		expect(banner.querySelector("[data-js-clear-chat]")).not.toBeNull();
		expect(template.content.querySelectorAll("[data-js-new-chat]")).toHaveLength(1);
		expect(template.content.querySelectorAll("[data-js-clear-chat]")).toHaveLength(1);
	});

	it("adds the new chat and clear chat buttons from the template to the user left banner", () => {
		// Arrange
		const manager = new BannerDataManager(createTemplate());

		// Act
		const banner = manager.getUserLeftContent() as DocumentFragment;

		// Assert
		expect(banner.textContent).toBe("You have left and the chat is now inactiveNew chatClear chat");
		expect(banner.querySelector("[data-js-new-chat]")).not.toBeNull();
		expect(banner.querySelector("[data-js-clear-chat]")).not.toBeNull();
	});

	it.each(["getAgentLeftContent", "getUserLeftContent"] as const)("puts a line break between the text and the buttons in %s", (method) => {
		// Arrange
		const manager = new BannerDataManager(createTemplate());

		// Act
		const banner = manager[method]() as DocumentFragment;

		// Assert
		expect(Array.from(banner.childNodes, node => node.nodeName)).toEqual(["#text", "BR", "BUTTON", "BUTTON"]);
	});

	it("returns an empty node when a button is missing from the template", () => {
		// Arrange
		const manager = new BannerDataManager(document.createElement("template"));

		// Act / Assert
		expect(manager.getClearChatButton().textContent).toBe("");
		expect(manager.getNewChatButton().textContent).toBe("");
	});
});
