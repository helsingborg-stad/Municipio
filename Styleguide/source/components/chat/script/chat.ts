import type InfoHandler from './handler/infoHandler';
import type MessageHandler from './handler/messageHandler';
import { scrollToBottom } from './helper/scroll';

class Chat implements ChatInterface {
	constructor(
		private container: HTMLElement,
		private messagesScrollContainer: HTMLElement,
		private input: ChatInputInterface,
		private clear: ClearInterface,
		private banner: BannerInterface,
		private footer: FooterInterface,
		private messageHandler: MessageHandler,
		private typingIndicator: TypingIndicatorInterface,
		private infoHandler: InfoHandler,
		private defaultShouldPersist: boolean = true,
	) {}

	public init(): void {
		this.input.subscribeToSend(() => {
			const messageContent = this.input.get();
			if (messageContent) {
				this.addMessage(messageContent, false);
				this.input.clear();
			}
		});

		this.input.subscribeToTyping(() => {
			this.getElement().dispatchEvent(new CustomEvent('chat:typing'));
		});
	}

	public disableSend(): void {
		this.input.disableSend();
	}

	public getElement(): HTMLElement {
		return this.container;
	}

	public getScrollContainer(): HTMLElement {
		return this.messagesScrollContainer;
	}

	/**
	 * Scrolls the message area to the bottom on the next animation frame,
	 * so newly added or edited content is accounted for.
	 */
	public scrollToBottom(): void {
		scrollToBottom(this.messagesScrollContainer);
	}

	public enableSend(): void {
		this.input.enableSend();
	}

	public disable(): void {
		this.input.disable();
	}

	public enable(): void {
		this.input.enable();
	}

	public showBanner(): void {
		this.banner.show();
	}

	public hideBanner(): void {
		this.banner.hide();
	}

	public isBannerVisible(): boolean {
		return this.banner.isVisible();
	}

	public setBannerContent(content: Node): void {
		this.banner.setContent(content);
	}

	public getBannerContent(): string {
		return this.banner.getContent();
	}

	public showFooter(): void {
		this.footer.show();
	}

	public hideFooter(): void {
		this.footer.hide();
	}

	public isFooterVisible(): boolean {
		return this.footer.isVisible();
	}

	public addFooterContent(content: Node, options?: FooterContentOptions): Node {
		return this.footer.add(content, options);
	}

	public removeFooterContent(content: Node): void {
		this.footer.remove(content);
	}

	public clearFooterContent(): void {
		this.footer.clear();
	}

	public setFooterContent(content: Node, options?: FooterContentOptions): void {
		this.footer.setContent(content, options);
	}

	public getFooterContent(): string {
		return this.footer.getContent();
	}

	public isFooterEmpty(): boolean {
		return this.footer.isEmpty();
	}

	public showTypingIndicator(label?: string): void {
		this.typingIndicator.show(label);
	}

	public hideTypingIndicator(): void {
		this.typingIndicator.hide();
	}

	public isTypingIndicatorVisible(): boolean {
		return this.typingIndicator.isVisible();
	}

	public addMessage(messageContent: string, isReply: boolean = false, shouldPersist?: boolean, id?: string, data: MessageData = {}): MessageInterface {
		const effectiveShouldPersist = shouldPersist ?? this.defaultShouldPersist;

		return this.messageHandler.add(messageContent, isReply, effectiveShouldPersist, id, data);
	}

	public addInfo(content: string, shouldPersist?: boolean, id?: string): InfoInterface {
		const effectiveShouldPersist = shouldPersist ?? this.defaultShouldPersist;

		return this.infoHandler.add(content, effectiveShouldPersist, id);
	}

	public setDefaultShouldPersist(shouldPersist: boolean): void {
		this.defaultShouldPersist = shouldPersist;
	}

	public deleteMessage(message: MessageInterface): void {
		this.messageHandler.delete(message);
	}

	public clearMessages(): void {
		this.clear.clear();
		this.typingIndicator.hide();
		this.getElement().dispatchEvent(new CustomEvent('chat:messages-cleared'));
	}

	public editMessage(newContent: string, message: MessageInterface): void {
		this.messageHandler.edit(newContent, message);
	}

	public updateMessage(message: MessageInterface): void {
		this.messageHandler.update(message);
	}

	public getMessages(): MessageInterface[] {
		return this.messageHandler.getMessages();
	}
}

export default Chat;
