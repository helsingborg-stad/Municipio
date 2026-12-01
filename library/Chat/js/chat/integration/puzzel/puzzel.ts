import { PUZZEL_BANNER_BUTTON_SELECTOR, PUZZEL_CHAT_STATUS } from "./enums";

class Puzzel implements ChatIntegrationInterface {
    private authenticated: AuthenticationData | undefined;
    private conversation: RouteConversationResponse | undefined;
    private chatStatus: PuzzelConversationStatusResponse | null = null;
    private startingConversation: Promise<boolean> | null = null;

    public constructor(
        private puzzelAuthenticator: PuzzelAuthenticatorInterface,
        private puzzelAvailabilityManager: PuzzelAvailabilityManagerInterface,
        private puzzelConversationManager: PuzzelConversationManagerInterface,
        private conversationStorageManager: ConversationStorageManagerInterface,
        private typingIndicatorHandler: PuzzelTypingIndicatorHandlerInterface,
        private incomingMessageHandler: PuzzelIncomingMessageHandlerInterface,
        private outgoingChatHandler: PuzzelOutgoingChatHandlerInterface,
        private agentLeftHandler: MetaDataHandler,
        private agentJoinedHandler: MetaDataHandler,
        private chatHistoryHandler: PuzzelChatHistoryHandlerInterface,
        private chatStatusHandler: PuzzelChatStatusHandlerInterface,
        private chatHandler: ChatHandlerInterface,
        private uiManager: ChatUiManagerInterface,
        private puzzelConfig: PuzzelConfigInterface,
        private bannerDataManager: BannerDataManagerInterface,
        private infoDataManager: InfoDataManagerInterface,
        private cachedAvailability: PuzzelAvailabilityManagerInterface,
    ) {
    }

    /**
     * The cheap check run on page load, deciding whether the chat bubble is shown. An ongoing
     * conversation is always shown, even outside opening hours, since the agent may still be in it.
     */
    public async canStart(): Promise<boolean> {
        if (this.hasConversation()) {
            return true;
        }

        try {
            return await this.cachedAvailability.isAvailable();
        } catch (error) {
            console.error("Failed to verify chat availability.", error);
            return false;
        }
    }

    /**
     * Resumes a stored conversation. Otherwise no conversation is started until the user's first
     * message; opening the chat only checks that Puzzel can take one. If it can't, this returns
     * false so the next assistant is tried, and the null chat shows an error when all of them fail.
     */
    public async init(): Promise<this|false> {
        this.chatHandler.setDefaultPersistedState(false);

        if (this.hasConversation()) {
            if (await this.connect() === "connected") {
                await this.startSession();
                this.setupChat();
                return this;
            }

            // Stale stored conversation: start over as if there was none.
            this.resetStoredConversation();
        }

        if (await this.checkAvailability() !== "available") {
            return false;
        }

        this.setupChat();
        return this;
    }

    private hasConversation(): boolean {
        return this.conversationStorageManager.getLocalStorage() !== null;
    }

    /**
     * Messages sent while the conversation is starting wait for that same start, so they are
     * sent in order. A conversation already started, e.g. a resumed one, is used as it is.
     */
    private ensureConversation(): Promise<boolean> {
        if (this.startingConversation) {
            return this.startingConversation;
        }

        if (this.hasConversation()) {
            return Promise.resolve(true);
        }

        this.startingConversation = this.enterQueue().finally(() => {
            this.startingConversation = null;
        });

        return this.startingConversation;
    }

    /**
     * Starts a conversation, which puts the user in the queue. Puzzel's availability is checked
     * again, since agents may have logged out since the chat was opened.
     */
    private async enterQueue(): Promise<boolean> {
        // The status handler enables the chat again once the conversation has a status.
        this.chatHandler.disable();

        let result = await this.connect();

        if (result === "connected") {
            try {
                await this.startSession();
                return true;
            } catch (error) {
                console.error("Failed to start the Puzzel conversation.", error);
                result = "failed";
            }
        }

        this.puzzelConversationManager.stopListening();
        this.resetStoredConversation();
        this.showUnavailable(result);
        return false;
    }

    private setupChat(): void {
        this.setupUi();
        this.registerBannerButtons();
        this.outgoingChatHandler.register({
            hasConversation: () => this.hasConversation(),
            ensureConversation: () => this.ensureConversation(),
        });
    }

    private async connect(): Promise<PuzzelConnectResult> {
        this.puzzelConversationManager.stopListening();
        this.typingIndicatorHandler.clearTypingState();
        this.chatHandler.setDefaultPersistedState(false);
        this.chatStatus = null;

        const storedAuthentication = this.conversationStorageManager.getLocalStorage()?.authenticationData;

        try {
            return storedAuthentication
                ? await this.resumeConversation(storedAuthentication)
                : await this.startNewConversation();
        } catch (error) {
            console.error("Failed to connect to the Puzzel conversation.", error);
            return "failed";
        }
    }

    /**
     * An ongoing conversation is resumed even outside opening hours: the agent may still be
     * in it, and the conversation status tells us whether it is still alive.
     */
    private async resumeConversation(authentication: AuthenticationData): Promise<PuzzelConnectResult> {
        this.authenticated = authentication;

        if (!await this.getChatStatus()) {
            return "failed";
        }

        const currentConversation = await this.puzzelConversationManager.getCurrentConversation();
        const currentMetaData = await this.puzzelConversationManager.getCurrentMetaData();
        this.chatHistoryHandler.load(currentConversation, currentMetaData);

        return "connected";
    }

    private async startNewConversation(): Promise<PuzzelConnectResult> {
        const authenticated = await this.authenticate();

        if (!authenticated) {
            return "failed";
        }

        const availability = await this.checkAvailability();

        if (availability !== "available") {
            return availability;
        }

        this.authenticated = authenticated;
        this.conversation = await this.puzzelConversationManager.startConversation();
        this.chatHandler.startNewSession();
        this.conversationStorageManager.setLocalStorage(this.conversation, authenticated);
        await this.puzzelConversationManager.sendUserJoinEventToConversation();

        return await this.getChatStatus() ? "connected" : "failed";
    }

    private async startSession(): Promise<void> {
        this.chatStatusHandler.handleStatusEvent(this.chatStatus!);
        await this.startConversationStatusListener();
        await this.startMetaDataListener();
        await this.startConversationListener();
    }

    /** The listeners are delegated, so they also catch buttons added to the banner later on. */
    private registerBannerButtons(): void {
        this.chatHandler.onElementClick(PUZZEL_BANNER_BUTTON_SELECTOR.CLEAR_CHAT, () => this.clearChat());
        this.chatHandler.onElementClick(PUZZEL_BANNER_BUTTON_SELECTOR.NEW_CHAT, () => this.startNewChat());
    }

    private clearChat(): void {
        this.forgetConversation();
        this.conversationStorageManager.clearChatBubbleOpenState();
        this.chatHandler.close();
    }

    /**
     * Empties the open chat for a new conversation, which starts with the user's next message.
     */
    private startNewChat(): void {
        this.forgetConversation();
        this.chatHandler.displayBanner(false);
        this.chatHandler.startNewSession();
        this.chatHandler.enable();
    }

    /**
     * Removes the conversation's stored and in-memory state, its visitor token and its messages,
     * so nothing is resumed on the next page load and the next conversation starts as a new visitor.
     */
    private forgetConversation(): void {
        // Must run before the conversation id is reset, since it stops the listeners by that id.
        this.puzzelConversationManager.stopListening();
        this.typingIndicatorHandler.clearTypingState();
        this.resetStoredConversation();
        this.puzzelAuthenticator.clearAuthentication();
        this.authenticated = undefined;
        this.conversation = undefined;
        this.chatStatus = null;
        this.chatHandler.clearMessages();
    }

    /** Locks the chat with a banner saying whether it is closed or something went wrong. */
    private showUnavailable(reason: PuzzelUnavailableReason): void {
        this.chatHandler.setBannerContent(
            reason === "unavailable"
                ? this.bannerDataManager.getChatClosedBannerContent()
                : this.bannerDataManager.getErrorBannerContent(),
        );
        this.chatHandler.displayBanner(true);
        this.chatHandler.endSession();
    }

    private setupUi(): void {
        this.uiManager.setTitle(this.puzzelConfig.getName());
        this.uiManager.setAvatar(this.puzzelConfig.getAvatar());
        this.uiManager.clearActions();
        this.uiManager.addMinimizeAction();
        this.uiManager.addCloseAction().addListener(() => {
            // Before the first message there is no conversation to leave; the chat just closes.
            if (!this.hasConversation()) {
                return;
            }

            this.chatHandler.setBannerContent(this.bannerDataManager.getUserLeftContent());
            this.chatHandler.displayBanner(true);
            this.chatHandler.endSession();
            this.puzzelConversationManager.sendUserLeaveEvent();
            this.chatHandler.addInfo(this.infoDataManager.getUserLeftInfoContent());
        });
    }

    private resetStoredConversation(): void {
        this.conversationStorageManager.clearLocalStorage();
        this.puzzelConversationManager.resetConversationId();
    }

    private async startMetaDataListener(): Promise<void> {
        await this.puzzelConversationManager.listenForMetaData((data) => {
            if (data?.type === "participantLeaveEvent") {
                this.chatHandler.endSession();
            }
            this.typingIndicatorHandler.handleMetaDataEvent(data);
            this.agentLeftHandler.handleMetaDataEvent(data);
            this.agentJoinedHandler.handleMetaDataEvent(data);
        });
    }


    private async startConversationListener(): Promise<void> {
        await this.puzzelConversationManager.listenForConversation((data) => {
            if (data?.type === "chat") {
                this.conversationStorageManager.updateLastActivity();
            }

            this.incomingMessageHandler.handleConversationEvent(data);
        });
    }

    private async startConversationStatusListener(): Promise<void> {
         await this.puzzelConversationManager.listenForConversationStatus((updatedStatus) => {
             if (
                 updatedStatus.status !== PUZZEL_CHAT_STATUS.IN_QUEUE &&
                 updatedStatus.status !== PUZZEL_CHAT_STATUS.ALLOCATED
                ) {
                this.puzzelConversationManager.stopListeningForConversationStatus();
            }

            this.chatStatusHandler.handleStatusEvent(updatedStatus);
        });
    }

    private async authenticate(): Promise<AuthenticationData | null> {
        try {
            return await this.puzzelAuthenticator.authenticate() ?? null;
        } catch (error) {
            console.error("Failed to authenticate with Puzzel.", error);
            return null;
        }
    }

    private async checkAvailability(): Promise<"available" | PuzzelUnavailableReason> {
        try {
            return await this.puzzelAvailabilityManager.isAvailable() ? "available" : "unavailable";
        } catch (error) {
            console.error("Failed to verify chat availability.", error);
            return "failed";
        }
    }

    private async getChatStatus(): Promise<PuzzelConversationStatusResponse|null> {
        this.chatStatus = this.chatStatus ?? this.chatStatusHandler.getStatus(await this.puzzelConversationManager.getConversationStatus());

        return this.chatStatus;
    }
}

export default Puzzel;
