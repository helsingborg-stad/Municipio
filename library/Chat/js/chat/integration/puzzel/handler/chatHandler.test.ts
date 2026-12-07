import ChatHandler from "./chatHandler";

describe("ChatHandler", () => {
	const createChat = () => {
		const element = document.createElement("div");
		return {
			element,
			setDefaultShouldPersist: jest.fn(),
			addMessage: jest.fn(),
			addInfo: jest.fn(),
			showBanner: jest.fn(),
			hideBanner: jest.fn(),
			setBannerContent: jest.fn(),
			disable: jest.fn(),
			enable: jest.fn(),
			showTypingIndicator: jest.fn(),
			hideTypingIndicator: jest.fn(),
			setFooterContent: jest.fn(),
			showFooter: jest.fn(),
			clearFooterContent: jest.fn(),
			hideFooter: jest.fn(),
			clearMessages: jest.fn(),
			getElement: jest.fn().mockReturnValue(element),
		};
	};

	it("forwards banner content to the chat", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.setBannerContent("Queue position: 2");

		// Assert
		expect(chat.setBannerContent).toHaveBeenCalledWith("Queue position: 2");
	});

	it("shows or hides the banner", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.displayBanner(true);
		handler.displayBanner(false);

		// Assert
		expect(chat.showBanner).toHaveBeenCalledTimes(1);
		expect(chat.hideBanner).toHaveBeenCalledTimes(1);
	});

	it("forwards info content to the chat", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.addInfo("Agent has joined the chat");

		// Assert
		expect(chat.addInfo).toHaveBeenCalledWith("Agent has joined the chat");
	});

	it("keeps an ended session disabled until a new session starts", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.endSession();
		handler.enable();

		// Assert
		expect(chat.disable).toHaveBeenCalledTimes(1);
		expect(chat.enable).not.toHaveBeenCalled();

		// Act
		handler.startNewSession();
		handler.enable();

		// Assert
		expect(chat.enable).toHaveBeenCalledTimes(1);
	});

	it("reports whether the session has ended", () => {
		// Arrange
		const handler = new ChatHandler(createChat());

		// Act / Assert
		expect(handler.isSessionEnded()).toBe(false);
		handler.endSession();
		expect(handler.isSessionEnded()).toBe(true);
		handler.startNewSession();
		expect(handler.isSessionEnded()).toBe(false);
	});

	it("notifies session ended listeners once when the session ends, and again after a new session ends", () => {
		// Arrange
		const handler = new ChatHandler(createChat());
		const listener = jest.fn();
		handler.onSessionEnded(listener);

		// Act
		handler.endSession();
		handler.endSession();
		const callsAfterFirstSession = listener.mock.calls.length;
		handler.startNewSession();
		handler.endSession();

		// Assert
		expect(callsAfterFirstSession).toBe(1);
		expect(listener).toHaveBeenCalledTimes(2);
	});

	it("passes a message to the listener before it is added", () => {
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const listener = jest.fn();
		const message = { getContent: () => "Hello" };
		handler.onBeforeMessageAdded(listener);

		chat.element.dispatchEvent(new CustomEvent("chat:before-message-added", { detail: message }));
		chat.element.dispatchEvent(new CustomEvent("chat:message-added", { detail: message }));

		expect(listener).toHaveBeenCalledTimes(1);
		expect(listener).toHaveBeenCalledWith(message);
	});

	describe("markMessageFailed", () => {
		afterEach(() => {
			delete (globalThis as any).municipioChatLocale;
		});

		const createMessage = () => {
			const container = document.createElement("div");
			container.innerHTML = `<div data-js-chat-message>Hello</div>`;
			return { container, getMessageContainer: () => container };
		};

		it("adds an error below the message, once", () => {
			// Arrange
			const handler = new ChatHandler(createChat());
			const message = createMessage();

			// Act
			handler.markMessageFailed(message);
			handler.markMessageFailed(message);

			// Assert
			const errors = message.container.querySelectorAll(".municipio-chat__message-error");
			expect(errors).toHaveLength(1);
			expect(errors[0].textContent).toBe("The message could not be sent");
			expect(errors[0].getAttribute("role")).toBe("alert");
			expect(message.container.classList.contains("municipio-chat__message--failed")).toBe(true);
		});

		it("uses the localized text", () => {
			// Arrange
			(globalThis as any).municipioChatLocale = { messageNotSent: "Meddelandet kunde inte skickas" };
			const message = createMessage();

			// Act
			new ChatHandler(createChat()).markMessageFailed(message);

			// Assert
			expect(message.container.querySelector(".municipio-chat__message-error")?.textContent)
				.toBe("Meddelandet kunde inte skickas");
		});

		it("does nothing for a message without a container", () => {
			expect(() => new ChatHandler(createChat()).markMessageFailed({})).not.toThrow();
		});
	});

	it("calls the typing listener on chat:typing events", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const listener = jest.fn();
		handler.onTyping(listener);

		// Act
		chat.element.dispatchEvent(new Event("chat:typing"));

		// Assert
		expect(listener).toHaveBeenCalledTimes(1);
	});

	it("forwards showing and hiding the typing indicator to the chat", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.showTypingIndicator();
		handler.hideTypingIndicator();

		// Assert
		expect(chat.showTypingIndicator).toHaveBeenCalledTimes(1);
		expect(chat.hideTypingIndicator).toHaveBeenCalledTimes(1);
	});

	it("forwards footer content to the chat without reserving space by default", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const content = document.createElement("div");

		// Act
		handler.setFooterContent(content);

		// Assert
		expect(chat.setFooterContent).toHaveBeenCalledWith(content, { reserveSpace: false });
	});

	it("forwards reserveSpace to the chat", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const content = document.createElement("div");

		// Act
		handler.setFooterContent(content, true);

		// Assert
		expect(chat.setFooterContent).toHaveBeenCalledWith(content, { reserveSpace: true });
	});

	it("forwards clearing the footer content to the chat", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.clearFooterContent();

		// Assert
		expect(chat.clearFooterContent).toHaveBeenCalledTimes(1);
	});

	it("shows or hides the footer", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.displayFooter(true);
		handler.displayFooter(false);

		// Assert
		expect(chat.showFooter).toHaveBeenCalledTimes(1);
		expect(chat.hideFooter).toHaveBeenCalledTimes(1);
	});

	it("forwards clearMessages to the chat", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act
		handler.clearMessages();

		// Assert
		expect(chat.clearMessages).toHaveBeenCalledTimes(1);
	});

	it("hides the popover the chat is shown in when closed", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const popover = document.createElement("div");
		popover.setAttribute("popover", "manual");
		popover.hidePopover = jest.fn();
		popover.appendChild(chat.element);

		// Act
		handler.close();

		// Assert
		expect(popover.hidePopover).toHaveBeenCalledTimes(1);
	});

	it("does nothing when closed outside a popover", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);

		// Act / Assert
		expect(() => handler.close()).not.toThrow();
	});

	it("calls the click listener only for clicks inside elements matching the selector", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const listener = jest.fn();
		chat.element.innerHTML = `<button data-js-clear-chat><span>Clear</span></button><button data-js-other>Other</button>`;
		handler.onElementClick("[data-js-clear-chat]", listener);

		// Act
		chat.element.querySelector("[data-js-other]")!.dispatchEvent(new MouseEvent("click", { bubbles: true }));
		chat.element.querySelector("[data-js-clear-chat] span")!.dispatchEvent(new MouseEvent("click", { bubbles: true }));

		// Assert
		expect(listener).toHaveBeenCalledTimes(1);
	});

	it("calls the submit listener, instead of sending the form, only for forms matching the selector", () => {
		// Arrange
		const chat = createChat();
		const handler = new ChatHandler(chat);
		const listener = jest.fn();
		chat.element.innerHTML = `<form data-js-mail-form></form><form data-js-other></form>`;
		handler.onFormSubmit("[data-js-mail-form]", listener);
		const mailForm = chat.element.querySelector("[data-js-mail-form]")!;
		const submit = new Event("submit", { bubbles: true, cancelable: true });

		// Act
		chat.element.querySelector("[data-js-other]")!.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
		mailForm.dispatchEvent(submit);

		// Assert
		expect(listener).toHaveBeenCalledTimes(1);
		expect(listener).toHaveBeenCalledWith(mailForm);
		expect(submit.defaultPrevented).toBe(true);
	});
});
