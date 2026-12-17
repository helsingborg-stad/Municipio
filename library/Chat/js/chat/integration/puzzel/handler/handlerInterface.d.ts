/** Starts the Puzzel conversation, which puts the user in the queue, when it is first needed. */
interface PuzzelConversationStarterInterface {
	hasConversation(): boolean;
	/** Resolves to false when no conversation could be started. */
	ensureConversation(): Promise<boolean>;
}

interface PuzzelOutgoingChatHandlerInterface {
	register(conversationStarter: PuzzelConversationStarterInterface): void;
}

interface MetaDataHandler {
    handleMetaDataEvent(data: PuzzelMetaDataEvent): boolean;
}
interface PuzzelTypingIndicatorHandlerInterface extends MetaDataHandler {
	clearTypingState(): void;
}

interface PuzzelIncomingMessageHandlerInterface {
	handleConversationEvent(data: PuzzelConversationEvent): void;
}

interface PuzzelTitleHandlerInterface {
	setAgentName(name: unknown): void;
	clearAgentName(): void;
	showTitle(): void;
}

interface PuzzelChatHistoryHandlerInterface {
	load(conversationEvents: PuzzelConversationEvent[], metaDataEvents: PuzzelMetaDataEvent[]): void;
}

interface PuzzelChatStatusHandlerInterface {
    getStatus(statuses: PuzzelConversationStatusResponse[]): PuzzelConversationStatusResponse|null;
    getCurrentStatus(statuses: PuzzelConversationStatusResponse[]): string|null;
	handleStatusEvent(status: PuzzelConversationStatusResponse): void;
}

interface ChatHandlerInterface {
	setDefaultPersistedState(state: boolean): void;
	addMessage(message: string, isAgent: boolean): void;
	addInfo(content: string): any;
	disable(): void;
	setBannerContent(content: string|Node): void;
	enable(): void;
	endSession(): void;
	isSessionEnded(): boolean;
	onSessionEnded(listener: () => void): void;
	startNewSession(): void;
	setFooterContent(content: Node, reserveSpace?: boolean): void;
	clearFooterContent(): void;
	displayFooter(show: boolean): void;
	showTypingIndicator(): void;
	hideTypingIndicator(): void;
	onBeforeMessageAdded(listener: (message: any) => void): void;
	onTyping(listener: () => void): void;
	markMessageFailed(message: any): void;
	displayBanner(show: boolean): void;
	clearMessages(): void;
	close(): void;
	onElementClick(selector: string, listener: (event: Event) => void): void;
	onFormSubmit(selector: string, listener: (form: HTMLFormElement) => void): void;
}