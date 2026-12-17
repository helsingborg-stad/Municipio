interface PuzzelConfigInterface {
    getAuthenticationUrl(): string;
    getCommunicationUrl(): string;
    getCustomerId(): string;
    getChatQueueKey(): string;
    getClientId(): string;
    getVisualQueueId(): string;
    getTimeId(): string | null;
    getName(): string;
    getAvatar(): string|null;
}

interface BannerDataManagerInterface {
    getQueueBannerContent(position: number): Node;
    getAgentLeftContent(): Node;
    getUserLeftContent(): Node;
    getErrorBannerContent(): Node;
    getChatClosedBannerContent(): Node;
    getNewChatButton(): Node;
    getClearChatButton(): Node;
}

interface FooterDataManagerInterface {
    getChatEndedContent(): Node | null;
    getMailFormContent(): Node | null;
}

interface InfoDataManagerInterface {
    getWaitingForAgentInfoContent(): string;
    getAgentJoinedInfoContent(agentName?: unknown): string;
    getAgentLeftInfoContent(agentName?: unknown): string;
    getUserLeftInfoContent(): string;
    getMailSentInfoContent(): string;
    getMailNotSentInfoContent(): string;
    getInfoContentFromType(type: string, senderRole?: string, senderName?: unknown): string | null;
}

interface PuzzelConversationManagerInterface {
    startConversation(): Promise<RouteConversationResponse>;
    getConversationId(): string;
    resetConversationId(): void;
    stopListening(): void;
    stopListeningForMetaData(): void;
    stopListeningForConversation(): void;
    stopListeningForConversationStatus(): void;
    sendUserJoinEventToConversation(): Promise<void>;
    sendUserLeaveEvent(): Promise<void>;
    listenForMetaData(callback: (data: PuzzelMetaDataEvent) => void): Promise<void>;
    listenForConversation(callback: (data: PuzzelConversationEvent) => void): Promise<void>;
    listenForConversationStatus(callback: (data: PuzzelConversationStatusResponse) => void): Promise<void>;
    sendUserMessage(content: string): Promise<void>;
    sendUserTypingEvent(): Promise<void>;
    getCurrentConversation(): Promise<PuzzelConversationEvent[]>;
    getCurrentMetaData(): Promise<PuzzelMetaDataEvent[]>;
    getConversationStatus(): Promise<PuzzelConversationStatusResponse[]>;
    downloadPdf(): Promise<Blob>;
    sendEmail(to: string): Promise<void>;
}

interface PuzzelAvailabilityManagerInterface {
    isAvailable(): Promise<boolean>;
}

type CreatePuzzelFunction = (
    chat: unknown,
    uiManager: ChatUiManagerInterface,
    puzzelConfig: PuzzelConfigInterface,
    name: string,
    chatTemplate: HTMLTemplateElement | null,
) => ChatIntegrationInterface;

interface PuzzelAuthenticatorInterface {
    getAccessToken(): Promise<string>;
    authenticate(): Promise<AuthenticationData>;
    clearAuthentication(): void;
}

type AuthenticationResponse = {
    access_token: string;
    refresh_token: string;
    expires_in: number;
    scope: string;
    token_type: string;
    visitor_id: string;
};

type AuthenticationData = AuthenticationResponse & {
    expires: number;
};

type RouteConversationResponse = {
    conversationId: string;
    iqSessionId: string;
    requestId: number;
    result: string | number;
};

type PuzzelLocalStorageData = RouteConversationResponse & {
    conversationData: RouteConversationResponse;
    authenticationData: AuthenticationData;
    /** Timestamp (ms) of the last sent/received message, used to expire idle conversations. */
    lastActivityAt?: number;
};

type PuzzelMetaDataEvent = {
    eventId: number;
    createdAt: string;
    senderId: string;
    senderRole: string;
    senderName: string;
    type: string;
    [key: string]: unknown;
};

type PuzzelConversationEvent = {
    eventId: number;
    createdAt: string;
    senderId: string;
    senderRole: string;
    senderName: string;
    type: string;
    message: string;
    [key: string]: unknown;
};

type PuzzelConversationStatusResponse = {
    createdAt: string;
    destination: string;
    eventId: number;
    requestId: number;
    iqSessionId: string;
    source: string;
    requestStart: string;
    mediaType: string;
    queueKey: string;
    queueEntryTime: string;
    queuePosition: number;
    status: string;
};

interface PuzzelChatOpenResponse {
    status?: string;
    isOpen?: string | boolean;
}

interface PuzzelQueueInfoResponse {
    openForWebAccess?: boolean;
    agentsReady?: number;
    agentsLoggedIn?: number;
}

/**
 * connected:   the conversation is ready to use.
 * unavailable: Puzzel cannot start a conversation right now (closed, no agents).
 * failed:      something went wrong, e.g. a failed request or a stale stored conversation.
 */
type PuzzelConnectResult = "connected" | PuzzelUnavailableReason;

/** "unavailable": closed or no agents logged in. "failed": something went wrong, e.g. a request failed. */
type PuzzelUnavailableReason = "unavailable" | "failed";
/** Everything the Puzzel integration needs, wired up in createPuzzel.ts. */
type PuzzelDependencies = {
    puzzelAuthenticator: PuzzelAuthenticatorInterface;
    puzzelAvailabilityManager: PuzzelAvailabilityManagerInterface;
    /** Only for the check on page load; starting a conversation always asks Puzzel again. */
    cachedAvailability: PuzzelAvailabilityManagerInterface;
    puzzelConversationManager: PuzzelConversationManagerInterface;
    conversationStorageManager: ConversationStorageManagerInterface;
    typingIndicatorHandler: PuzzelTypingIndicatorHandlerInterface;
    incomingMessageHandler: PuzzelIncomingMessageHandlerInterface;
    outgoingChatHandler: PuzzelOutgoingChatHandlerInterface;
    agentLeftHandler: MetaDataHandler;
    agentJoinedHandler: MetaDataHandler;
    chatHistoryHandler: PuzzelChatHistoryHandlerInterface;
    titleHandler: PuzzelTitleHandlerInterface;
    chatStatusHandler: PuzzelChatStatusHandlerInterface;
    chatHandler: ChatHandlerInterface;
    uiManager: ChatUiManagerInterface;
    puzzelConfig: PuzzelConfigInterface;
    bannerDataManager: BannerDataManagerInterface;
    footerDataManager: FooterDataManagerInterface;
    infoDataManager: InfoDataManagerInterface;
};
