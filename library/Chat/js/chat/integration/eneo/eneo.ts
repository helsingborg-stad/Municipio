import type MarkdownIt from "markdown-it";
import { EneoSessionFactory } from "./eneoSessionFactory";
import { EneoSession } from "./eneoSession";

class Eneo implements EneoInterface {
	private static readonly scrollKeys = ["ArrowUp", "ArrowDown", "PageUp", "PageDown", "Home", "End", " "];

	private session: EneoSession | null = null;
	private streamedContent: string = "";
	private activeRequestId: number = 0;

	constructor(
		private readonly sessionFactory: EneoSessionFactory,
		private readonly chat: any,
		private readonly markdownParser: MarkdownIt,
		private readonly feedbackFactory: FeedbackFactoryInterface,
		private readonly feedbackApi: FeedbackApiInterface,
		private readonly uiManager: ChatUiManagerInterface,
		private readonly assistantName: string,
		private readonly assistantAvatar: string | null,
		private readonly persistSession: boolean = true,
	) {}

	public init(): Promise<this|false> {
		this.session = this.sessionFactory.create(
			this.assistantName,
			this.persistSession,
		);

		this.listenForUserMessages();
		this.chat.setDefaultShouldPersist(this.persistSession);
		this.uiManager.clearActions();
		this.uiManager.addMinimizeAction();
		this.uiManager.setTitle(this.assistantName);
		this.uiManager.setAvatar(this.assistantAvatar);
		const clear = this.uiManager.addClearAction();

		clear.addListener(() => {
			this.createNewEneoSession();
		});

		return Promise.resolve(this);
	}

	private postMessageStat(): void {
		this.feedbackApi.postStat("message");
	}

	public createNewEneoSession(): void {
		// Cancels a reply that is still streaming, so it doesn't end up in the cleared chat
		this.activeRequestId++;
		this.chat.hideTypingIndicator();
		this.chat.enableSend();

		this.session = this.sessionFactory.create(
			this.assistantName,
			this.persistSession,
		);
		this.session.clearSessionForAssistant(this.assistantName ?? "");
	}

	private listenForUserMessages(): void {
		this.chat.getElement().addEventListener("chat:message-added", (e: any) => {
			const message = e.detail;

			if (message.getIsReply()) {
				return;
			}

			this.sendMessage(message.getContent());
		});
	}

	private renderMarkdown(content: string): string {
		try {
			return this.markdownParser.render(content);
		} catch (error) {
			console.error(
				"[Chat] Failed to render markdown, falling back to escaped text.",
				error,
			);
			return `<p>${this.markdownParser.utils.escapeHtml(content)}</p>`;
		}
	}

	private async sendMessage(message: string): Promise<void> {
		if (!this.session) return;

		const requestId = ++this.activeRequestId;
		const isCancelled = (): boolean => requestId !== this.activeRequestId;

		this.chat.showTypingIndicator();
		this.chat.disableSend();
		this.streamedContent = "";
		let replyMessage: any = null;
		let contentAdded = false;
		const userScroll = this.watchUserScroll();

		try {
			for await (const event of this.session.ask(message)) {
				if (isCancelled()) {
					break;
				}

				switch (event.type) {
					case "text":
						this.streamedContent = event.content;
						replyMessage = this.renderReply(
							this.renderMarkdown(this.streamedContent),
							replyMessage,
							!userScroll.hasScrolled(),
						);
						contentAdded = true;
						break;
					case "tool_call":
						// No text to show yet, so the typing indicator stays up while the tool runs
						contentAdded = true;
						break;
					case "done":
						if (this.streamedContent) {
							replyMessage = this.renderReply(
								this.renderMarkdown(this.streamedContent),
								replyMessage,
								!userScroll.hasScrolled(),
							);
						}
						if (replyMessage) {
							this.feedbackFactory.create(replyMessage);
						}
						if (contentAdded) {
							this.postMessageStat();
						}
						break;
				}
			}
		} catch (error) {
			console.error("[Chat] Error during message processing:", error);
			if (!isCancelled()) {
				this.renderReply(
					municipioChatLocale.errorMessage,
					replyMessage,
					!userScroll.hasScrolled(),
				);
			}
		} finally {
			userScroll.stop();

			// A cancelled request leaves the UI alone, since the chat was reset when it was cancelled
			if (!isCancelled()) {
				this.chat.hideTypingIndicator();
				this.chat.enableSend();
			}
		}
	}

	/**
	 * Creates the reply message the first time, then edits it.
	 * Returns the message so the caller can keep a reference to it.
	 */
	private renderReply(content: string, replyMessage: any, scrollToBottom: boolean): any {
		if (!replyMessage) {
			this.chat.hideTypingIndicator();
			return this.chat.addMessage(content, true);
		}

		this.chat.editMessage(content, replyMessage);
		if (scrollToBottom) {
			this.chat.scrollToBottom();
		}
		return replyMessage;
	}

	/**
	 * Watches for the user scrolling the chat themselves, by wheel, touch, keyboard or
	 * dragging the scrollbar. Plain scroll events are not used, since scrollToBottom()
	 * fires them too.
	 */
	private watchUserScroll(): { hasScrolled: () => boolean; stop: () => void } {
		const scrollContainer: HTMLElement | null = this.chat.getScrollContainer();
		const controller = new AbortController();
		const options = { passive: true, signal: controller.signal };
		let hasScrolled = false;

		const markScrolled = (): void => {
			hasScrolled = true;
			controller.abort();
		};

		scrollContainer?.addEventListener("wheel", markScrolled, options);
		scrollContainer?.addEventListener("touchmove", markScrolled, options);
		scrollContainer?.addEventListener("keydown", (event: KeyboardEvent) => {
			if (Eneo.scrollKeys.includes(event.key)) {
				markScrolled();
			}
		}, options);
		// A pointerdown on the container itself, not on a message inside it, is the scrollbar
		scrollContainer?.addEventListener("pointerdown", (event: PointerEvent) => {
			if (event.target === scrollContainer) {
				markScrolled();
			}
		}, options);

		return {
			hasScrolled: () => hasScrolled,
			stop: () => controller.abort(),
		};
	}
}

export default Eneo;