class ChatHandler implements ChatHandlerInterface {
	private sessionEnded = false;

	public constructor(private chat: any) {}

	public setDefaultPersistedState(state: boolean): void {
		this.chat.setDefaultShouldPersist(state);
	}

	public addMessage(message: string, isAgent: boolean): void {
		this.chat.addMessage(message, isAgent);
	}

	public addInfo(content: string): void {
		this.chat.addInfo(content);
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
		this.sessionEnded = true;
		this.disable();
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

	public addPendingMessage(): any {
		return this.chat.addPendingMessage();
	}

	public deleteMessage(message: any): void {
		this.chat.deleteMessage(message);
	}

	public onMessageAdded(listener: (message: any) => void): void {
		this.chat.getElement().addEventListener("chat:message-added", (event: any) => {
			listener(event.detail);
		});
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
}

export default ChatHandler;