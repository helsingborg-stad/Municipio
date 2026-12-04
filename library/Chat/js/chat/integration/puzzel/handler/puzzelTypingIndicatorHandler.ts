class PuzzelTypingIndicatorHandler implements PuzzelTypingIndicatorHandlerInterface {
    private static readonly typingTimeoutMs = 7000;

    private isTyping: boolean = false;
    private typingTimeoutId: ReturnType<typeof setTimeout> | null = null;

    public constructor(
        private chatHandler: ChatHandlerInterface,
    ) {
    }

    public handleMetaDataEvent(data: PuzzelMetaDataEvent): boolean {
        if (!data || data.senderRole !== "agent" || data.type !== "typingEvent") {
            return false;
        }

        if (!this.isTyping) {
            this.chatHandler.showTypingIndicator();
            this.isTyping = true;
        }

        this.resetTypingTimeout();
        return true;
    }

    public clearTypingState(): void {
        if (this.typingTimeoutId) {
            clearTimeout(this.typingTimeoutId);
            this.typingTimeoutId = null;
        }

        this.hideTypingIndicator();
    }

    private hideTypingIndicator(): void {
        if (this.isTyping) {
            this.chatHandler.hideTypingIndicator();
            this.isTyping = false;
        }
    }

    private resetTypingTimeout(): void {
        if (this.typingTimeoutId) {
            clearTimeout(this.typingTimeoutId);
        }

        this.typingTimeoutId = setTimeout(() => {
            this.hideTypingIndicator();
            this.typingTimeoutId = null;
        }, PuzzelTypingIndicatorHandler.typingTimeoutMs);
    }
}

export default PuzzelTypingIndicatorHandler;
