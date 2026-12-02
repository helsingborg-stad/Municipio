class PuzzelOutgoingChatHandler implements PuzzelOutgoingChatHandlerInterface {
	private isRegistered = false;

	public constructor(
		private chatHandler: ChatHandlerInterface,
		private puzzelConversationManager: PuzzelConversationManagerInterface,
	) {
	}

	/**
	 * The conversation is started by the user's first message, so every message first makes sure
	 * there is one. Typing before that is not sent, since there is no conversation to send it to.
	 * A message that is not sent, because sending failed or no conversation could be started,
	 * is marked with an error.
	 */
	public register(conversationStarter: PuzzelConversationStarterInterface): void {
		if (this.isRegistered) {
			return;
		}

		this.chatHandler.onMessageAdded(async (message: any) => {
			if (message.getIsReply()) {
				return;
			}

			const content = message.getContent();

			if (!content || content.trim() === "") {
				return;
			}

			try {
				if (!await conversationStarter.ensureConversation()) {
					this.chatHandler.markMessageFailed(message);
					return;
				}

				await this.puzzelConversationManager.sendUserMessage(content);
			} catch (error) {
				console.error("Failed to send the message to Puzzel.", error);
				this.chatHandler.markMessageFailed(message);
			}
		});

		this.chatHandler.onTyping(() => {
			if (conversationStarter.hasConversation()) {
				void this.puzzelConversationManager.sendUserTypingEvent();
			}
		});

		this.isRegistered = true;
	}
}

export default PuzzelOutgoingChatHandler;
