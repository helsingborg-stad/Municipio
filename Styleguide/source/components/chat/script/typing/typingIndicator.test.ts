import Footer from '../footer/footer';
import TypingIndicator from './typingIndicator';

describe('TypingIndicator', () => {
	let chatElement: HTMLElement;
	let footerElement: HTMLElement;
	let footer: Footer;
	let typingIndicator: TypingIndicator;

	beforeEach(() => {
		chatElement = document.createElement('div');
		footerElement = document.createElement('div');
		footer = new Footer(footerElement);
		typingIndicator = new TypingIndicator(chatElement, footer);
	});

	it('renders three dots inside a status element', () => {
		const element = typingIndicator.getElement();

		expect(element.classList.contains('c-chat__typing-indicator')).toBe(true);
		expect(element.getAttribute('role')).toBe('status');
		expect(element.children).toHaveLength(3);
	});

	it('adds itself to the footer and shows the footer', () => {
		typingIndicator.show();

		expect(footer.has(typingIndicator.getElement())).toBe(true);
		expect(footer.isVisible()).toBe(true);
		expect(typingIndicator.isVisible()).toBe(true);
	});

	it('sets the accessible label when given', () => {
		typingIndicator.show('Chatbot is typing');

		expect(typingIndicator.getElement().getAttribute('aria-label')).toBe('Chatbot is typing');
	});

	it('is only added once when shown repeatedly', () => {
		typingIndicator.show();
		typingIndicator.show();

		expect(footerElement.querySelectorAll('.c-chat__typing-indicator')).toHaveLength(1);
	});

	it('removes itself and hides the footer when nothing else is in it', () => {
		typingIndicator.show();
		typingIndicator.hide();

		expect(footer.has(typingIndicator.getElement())).toBe(false);
		expect(footer.isVisible()).toBe(false);
		expect(typingIndicator.isVisible()).toBe(false);
	});

	it('keeps the footer visible when it has other content', () => {
		const other = footer.add(document.createElement('span'));

		typingIndicator.show();
		typingIndicator.hide();

		expect(footer.has(other)).toBe(true);
		expect(footer.isVisible()).toBe(true);
	});

	it('dispatches shown and hidden events once per change', () => {
		const shown = jest.fn();
		const hidden = jest.fn();
		chatElement.addEventListener('chat:typing-indicator-shown', shown);
		chatElement.addEventListener('chat:typing-indicator-hidden', hidden);

		typingIndicator.show();
		typingIndicator.show();
		typingIndicator.hide();
		typingIndicator.hide();

		expect(shown).toHaveBeenCalledTimes(1);
		expect(hidden).toHaveBeenCalledTimes(1);
	});

	it('does nothing when hidden before being shown', () => {
		expect(() => typingIndicator.hide()).not.toThrow();
		expect(footer.isVisible()).toBe(false);
	});
});
