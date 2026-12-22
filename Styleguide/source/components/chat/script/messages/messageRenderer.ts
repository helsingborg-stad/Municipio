import { scrollToBottom } from '../helper/scroll';

class MessageRenderer {
	constructor(
		private messageArea: HTMLElement,
		private container: HTMLElement,
	) {}

	public render(message: MessageInterface): void {
		this.messageArea.appendChild(message.getMessageContainer());
		scrollToBottom(this.container);
	}
}

export default MessageRenderer;
