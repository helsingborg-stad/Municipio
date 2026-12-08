import { getLocalizedString } from "../../../helper/translations";

const FAILED_MESSAGE_CLASS = "municipio-chat__message--failed";
const MESSAGE_ERROR_CLASS = "municipio-chat__message-error";

class ChatHandler implements ChatHandlerInterface {
	private sessionEnded = false;
	private sessionEndedListeners: Array<() => void> = [];

	public constructor(private chat: any) {}

	public setDefaultPersistedState(state: boolean): void {
		this.chat.setDefaultShouldPersist(state);
	}

	public addMessage(message: string, isAgent: boolean): void {
		this.chat.addMessage(message, isAgent);
	}

	public addInfo(content: string): any {
		return this.chat.addInfo(content);
	}

	public displayBanner(show: boolean): void {
		show ? this.chat.showBanner() : this.chat.hideBanner();
	}

	public setBannerContent(content: string|Node): void {
		this.chat.setBannerContent(content);
	}

	public disable(): void {
		this.chat.disable();
	}

	/** Permanently disables the current conversation until a new one starts. */
	public endSession(): void {
		const wasEnded = this.sessionEnded;
		this.sessionEnded = true;
		this.disable();

		if (!wasEnded) {
			this.sessionEndedListeners.forEach((listener) => listener());
		}
	}

	/** Called once each time the session ends, not again for an already ended session. */
	public onSessionEnded(listener: () => void): void {
		this.sessionEndedListeners.push(listener);
	}

	public isSessionEnded(): boolean {
		return this.sessionEnded;
	}

	/** Clears the terminal lock for a newly created conversation. */
	public startNewSession(): void {
		this.sessionEnded = false;
	}

	public enable(): void {
		if (!this.sessionEnded) {
			this.chat.enable();
		}
	}

	public displayFooter(show: boolean): void {
		show ? this.chat.showFooter() : this.chat.hideFooter();
	}

	/** Replaces everything in the footer. Pass a single element, not a DocumentFragment. */
	public setFooterContent(content: Node, reserveSpace: boolean = false): void {
		this.chat.setFooterContent(content, { reserveSpace });
	}

	/** Hiding the footer keeps its content, and the typing indicator shows the footer again, so clear it too. */
	public clearFooterContent(): void {
		this.chat.clearFooterContent();
	}

	public showTypingIndicator(): void {
		this.chat.showTypingIndicator();
	}

	public hideTypingIndicator(): void {
		this.chat.hideTypingIndicator();
	}

	public onBeforeMessageAdded(listener: (message: any) => void): void {
		this.chat.getElement().addEventListener("chat:before-message-added", (event: any) => {
			listener(event.detail);
		});
	}

	/** Adds a short error below a message of the user's that could not be sent. */
	public markMessageFailed(message: any): void {
		const container: HTMLElement | undefined = message?.getMessageContainer?.();

		if (!container || container.classList.contains(FAILED_MESSAGE_CLASS)) {
			return;
		}

		const error = document.createElement("span");
		error.className = MESSAGE_ERROR_CLASS;
		error.setAttribute("role", "alert");
		error.textContent = getLocalizedString("messageNotSent", "The message could not be sent");

		container.classList.add(FAILED_MESSAGE_CLASS);
		container.appendChild(error);
	}

	public onTyping(listener: () => void): void {
		this.chat.getElement().addEventListener("chat:typing", listener);
	}

	public clearMessages(): void {
		this.chat.clearMessages();
	}

	/** Hides the popover the chat is shown in (the chat bubble). Chats outside a popover are left as is. */
	public close(): void {
		const popover = this.chat.getElement().closest("[popover]");

		if (popover instanceof HTMLElement && typeof popover.hidePopover === "function") {
			popover.hidePopover();
		}
	}

	/**
	 * Delegated so it also works for elements added later, e.g. buttons cloned into the banner.
	 */
	public onElementClick(selector: string, listener: (event: Event) => void): void {
		this.chat.getElement().addEventListener("click", (event: Event) => {
			if (event.target instanceof Element && event.target.closest(selector)) {
				listener(event);
			}
		});
	}

	/** Delegated like onElementClick. The form is never sent to its action, the listener handles it instead. */
	public onFormSubmit(selector: string, listener: (form: HTMLFormElement) => void): void {
		this.chat.getElement().addEventListener("submit", (event: Event) => {
			if (event.target instanceof HTMLFormElement && event.target.matches(selector)) {
				event.preventDefault();
				listener(event.target);
			}
		});
	}
}

export default ChatHandler;