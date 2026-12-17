import FooterDataManager from "./footerDataManager";

describe("FooterDataManager", () => {
	const createTemplate = (html: string): HTMLTemplateElement => {
		const template = document.createElement("template");
		template.innerHTML = html;
		return template;
	};

	it("returns a copy of the chat ended buttons from the template", () => {
		// Arrange
		const template = createTemplate('<div data-js-chat-ended-actions><button data-js-get-pdf></button><button data-js-mail-me></button></div>');
		const manager = new FooterDataManager(template);

		// Act
		const content = manager.getChatEndedContent() as HTMLElement;

		// Assert
		expect(content.matches("[data-js-chat-ended-actions]")).toBe(true);
		expect(content.querySelector("[data-js-get-pdf]")).not.toBeNull();
		expect(content.querySelector("[data-js-mail-me]")).not.toBeNull();
		expect(content).not.toBe(template.content.firstElementChild);
	});

	it.each([
		["the template has no buttons", createTemplate("<div></div>")],
		["there is no template", null],
	])("returns null when %s", (_label, template) => {
		// Act
		const content = new FooterDataManager(template).getChatEndedContent();

		// Assert
		expect(content).toBeNull();
	});

	it("returns a copy of the mail form from the template", () => {
		// Arrange
		const template = createTemplate('<form data-js-mail-form><input type="email" name="email"><button data-js-mail-cancel></button></form>');
		const manager = new FooterDataManager(template);

		// Act
		const content = manager.getMailFormContent() as HTMLElement;

		// Assert
		expect(content.matches("form[data-js-mail-form]")).toBe(true);
		expect(content.querySelector('input[name="email"]')).not.toBeNull();
		expect(content).not.toBe(template.content.firstElementChild);
	});

	it.each([
		["the template has no mail form", createTemplate("<div></div>")],
		["there is no template", null],
	])("returns no mail form when %s", (_label, template) => {
		// Act
		const content = new FooterDataManager(template).getMailFormContent();

		// Assert
		expect(content).toBeNull();
	});
});
