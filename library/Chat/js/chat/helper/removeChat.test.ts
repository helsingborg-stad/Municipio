import { removeChat, showBubbleTriggers } from "./removeChat";

describe("removeChat", () => {
	afterEach(() => {
		document.body.innerHTML = "";
	});

	it("removes the popover and only its own bubble trigger", () => {
		// Arrange
		document.body.innerHTML = `
			<button data-js-municipio-chat-bubble-trigger popovertarget="chat-global-root"></button>
			<button data-js-municipio-chat-bubble-trigger popovertarget="other-root" id="other-trigger"></button>
			<div id="chat-global-root" popover><div id="chat"></div></div>
		`;

		// Act
		removeChat(document.getElementById("chat"));

		// Assert
		expect(document.getElementById("chat-global-root")).toBeNull();
		expect(document.querySelector('[popovertarget="chat-global-root"]')).toBeNull();
		expect(document.getElementById("other-trigger")).not.toBeNull();
	});

	it("does nothing without a chat element", () => {
		expect(() => removeChat(null)).not.toThrow();
	});
});

describe("showBubbleTriggers", () => {
	it("shows only the triggers for the given popover", () => {
		// Arrange
		document.body.innerHTML = `
			<button data-js-municipio-chat-bubble-trigger popovertarget="chat-global-root" id="global" class="u-display--none"></button>
			<button data-js-municipio-chat-bubble-trigger popovertarget="other-root" id="other" class="u-display--none"></button>
		`;

		// Act
		showBubbleTriggers("chat-global-root");

		// Assert
		expect(document.getElementById("global")?.classList.contains("u-display--none")).toBe(false);
		expect(document.getElementById("other")?.classList.contains("u-display--none")).toBe(true);
	});
});
