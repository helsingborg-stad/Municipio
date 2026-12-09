import { downloadFile } from "../../helper/downloadFile";
import { PUZZEL_BANNER_BUTTON_SELECTOR, PUZZEL_CHAT_STATUS, PUZZEL_FOOTER_BUTTON_SELECTOR, PUZZEL_MAIL_FORM_SELECTOR } from "./enums";

class Puzzel implements ChatIntegrationInterface {
    private authenticated: AuthenticationData | undefined;
    private conversation: RouteConversationResponse | undefined;
    private chatStatus: PuzzelConversationStatusResponse | null = null;
    private startingConversation: Promise<boolean> | null = null;
    private downloadingPdf = false;
    private sendingEmail = false;

    public constructor(private readonly deps: PuzzelDependencies) {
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
            return await this.deps.cachedAvailability.isAvailable();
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
        this.deps.chatHandler.setDefaultPersistedState(false);
        this.deps.chatHandler.onSessionEnded(() => {
            this.stopPolling();
            this.showChatEndedFooter();
        });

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
        return this.deps.conversationStorageManager.getLocalStorage() !== null;
    }

    /**
     * Messages sent while the conversation is starting wait for that same start, so they are
     * sent in order. A conversation already started, e.g. a resumed one, is used as it is.
     *
     * A new conversation is marked in the chat, setting it apart from earlier messages, e.g. from
     * an AI assistant. If it could not be started, the mark is removed again.
     */
    private ensureConversation(): Promise<boolean> {
        if (this.startingConversation) {
            return this.startingConversation;
        }

        if (this.hasConversation()) {
            return Promise.resolve(true);
        }

        const waitingInfo = this.deps.chatHandler.addInfo(this.deps.infoDataManager.getWaitingForAgentInfoContent());

        this.startingConversation = this.enterQueue().then((started) => {
            if (!started) {
                waitingInfo?.delete?.();
            }

            return started;
        }).finally(() => {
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
        this.deps.chatHandler.disable();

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

        this.deps.puzzelConversationManager.stopListening();
        this.resetStoredConversation();
        this.showUnavailable(result);
        return false;
    }

    private setupChat(): void {
        this.setupUi();
        this.registerBannerButtons();
        this.registerFooterButtons();
        this.deps.outgoingChatHandler.register({
            hasConversation: () => this.hasConversation(),
            ensureConversation: () => this.ensureConversation(),
        });
    }

    private async connect(): Promise<PuzzelConnectResult> {
        this.deps.puzzelConversationManager.stopListening();
        this.deps.typingIndicatorHandler.clearTypingState();
        this.deps.chatHandler.setDefaultPersistedState(false);
        this.chatStatus = null;

        const storedAuthentication = this.deps.conversationStorageManager.getLocalStorage()?.authenticationData;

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

        const currentConversation = await this.deps.puzzelConversationManager.getCurrentConversation();
        const currentMetaData = await this.deps.puzzelConversationManager.getCurrentMetaData();
        this.deps.chatHandler.addInfo(this.deps.infoDataManager.getWaitingForAgentInfoContent());
        this.deps.chatHistoryHandler.load(currentConversation, currentMetaData);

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
        this.conversation = await this.deps.puzzelConversationManager.startConversation();
        this.deps.chatHandler.startNewSession();
        this.deps.conversationStorageManager.setLocalStorage(this.conversation, authenticated);
        await this.deps.puzzelConversationManager.sendUserJoinEventToConversation();

        return await this.getChatStatus() ? "connected" : "failed";
    }

    /**
     * Polling stops whenever the session ends (the agent or user left, the conversation was disconnected
     * or failed), since nothing more comes in. The conversation is kept, so it can still be shown.
     * Without a stored conversation, e.g. after it was cleared, there is nothing left to stop.
     */
    private stopPolling(): void {
        if (this.hasConversation()) {
            this.deps.puzzelConversationManager.stopListening();
        }
    }

    /** Only a conversation that took place has something to save or mail, not e.g. a closed chat. */
    private showChatEndedFooter(): void {
        const content = this.deps.footerDataManager.getChatEndedContent();

        if (this.hasConversation() && content) {
            this.deps.chatHandler.setFooterContent(content, true);
            this.deps.chatHandler.displayFooter(true);
        }
    }

    private async startSession(): Promise<void> {
        this.deps.chatStatusHandler.handleStatusEvent(this.chatStatus!);

        // A conversation that had already ended, e.g. reloaded after the agent left, is not polled.
        if (this.deps.chatHandler.isSessionEnded()) {
            return;
        }

        await this.startConversationStatusListener();
        await this.startMetaDataListener();
        await this.startConversationListener();
    }

    /** The listeners are delegated, so they also catch buttons added to the banner later on. */
    private registerBannerButtons(): void {
        this.deps.chatHandler.onElementClick(PUZZEL_BANNER_BUTTON_SELECTOR.CLEAR_CHAT, () => this.clearChat());
        this.deps.chatHandler.onElementClick(PUZZEL_BANNER_BUTTON_SELECTOR.NEW_CHAT, () => this.startNewChat());
    }

    /** The listeners are delegated, so they also catch the buttons added to the footer once the chat has ended. */
    private registerFooterButtons(): void {
        this.deps.chatHandler.onElementClick(PUZZEL_FOOTER_BUTTON_SELECTOR.GET_PDF, () => this.downloadPdf());
        this.deps.chatHandler.onElementClick(PUZZEL_FOOTER_BUTTON_SELECTOR.MAIL_ME, () => this.showMailForm());
        this.deps.chatHandler.onElementClick(PUZZEL_FOOTER_BUTTON_SELECTOR.MAIL_CANCEL, () => this.showChatEndedFooter());
        this.deps.chatHandler.onFormSubmit(PUZZEL_MAIL_FORM_SELECTOR, (form) => this.sendEmail(form));
    }

    /** Replaces the chat ended buttons with the form asking for the email to send the conversation to. */
    private showMailForm(): void {
        const content = this.deps.footerDataManager.getMailFormContent();

        if (this.hasConversation() && content) {
            this.deps.chatHandler.setFooterContent(content, true);
            this.deps.chatHandler.displayFooter(true);

            if (content instanceof HTMLElement) {
                content.querySelector("input")?.focus();
            }
        }
    }

    /**
     * Emails the conversation's transcript to the address in the form. The browser has already
     * validated the address, since it is a required email field. Once Puzzel has accepted it, the
     * chat ended buttons are shown again. If it failed, the form stays so the user can try again.
     * Submits while it is being sent are ignored, so it is only sent once.
     */
    private async sendEmail(form: HTMLFormElement): Promise<void> {
        const to = String(new FormData(form).get("email") ?? "").trim();

        if (this.sendingEmail || !to || !this.hasConversation()) {
            return;
        }

        this.sendingEmail = true;

        try {
            await this.deps.puzzelConversationManager.sendEmail(to);
            this.deps.chatHandler.addInfo(this.deps.infoDataManager.getMailSentInfoContent());
            this.showChatEndedFooter();
        } catch (error) {
            console.error("Failed to email the conversation.", error);
            this.deps.chatHandler.addInfo(this.deps.infoDataManager.getMailNotSentInfoContent());
        } finally {
            this.sendingEmail = false;
        }
    }

    /**
     * Saves the conversation's transcript as a PDF. Clicks while it is being fetched are ignored,
     * so it is only saved once.
     */
    private async downloadPdf(): Promise<void> {
        if (this.downloadingPdf || !this.hasConversation()) {
            return;
        }

        this.downloadingPdf = true;

        try {
            const pdf = await this.deps.puzzelConversationManager.downloadPdf();
            downloadFile(pdf, this.getPdfFileName());
        } catch (error) {
            console.error("Failed to download the conversation as PDF.", error);
        } finally {
            this.downloadingPdf = false;
        }
    }

    /** Puzzel sends no file name, so the PDF is named after today's date, e.g. chat-2026-12-07.pdf. */
    private getPdfFileName(): string {
        const today = new Date();
        const pad = (value: number) => String(value).padStart(2, "0");

        return `chat-${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}.pdf`;
    }

    private clearChat(): void {
        this.forgetConversation();
        this.deps.conversationStorageManager.clearChatBubbleOpenState();
        this.deps.chatHandler.close();
    }

    /**
     * Empties the open chat for a new conversation, which starts with the user's next message.
     */
    private startNewChat(): void {
        this.forgetConversation();
        this.deps.chatHandler.displayBanner(false);
        this.deps.chatHandler.startNewSession();
        this.deps.chatHandler.enable();
    }

    /**
     * Removes the conversation's stored and in-memory state, its visitor token and its messages,
     * so nothing is resumed on the next page load and the next conversation starts as a new visitor.
     */
    private forgetConversation(): void {
        // Must run before the conversation id is reset, since it stops the listeners by that id.
        this.deps.puzzelConversationManager.stopListening();
        this.deps.typingIndicatorHandler.clearTypingState();
        this.resetStoredConversation();
        this.deps.puzzelAuthenticator.clearAuthentication();
        this.authenticated = undefined;
        this.conversation = undefined;
        this.chatStatus = null;
        this.deps.chatHandler.clearMessages();
        this.deps.chatHandler.clearFooterContent();
        this.deps.chatHandler.displayFooter(false);
        this.deps.titleHandler.clearAgentName();
    }

    /** Locks the chat with a banner saying whether it is closed or something went wrong. */
    private showUnavailable(reason: PuzzelUnavailableReason): void {
        this.deps.chatHandler.setBannerContent(
            reason === "unavailable"
                ? this.deps.bannerDataManager.getChatClosedBannerContent()
                : this.deps.bannerDataManager.getErrorBannerContent(),
        );
        this.deps.chatHandler.displayBanner(true);
        this.deps.chatHandler.endSession();
    }

    private setupUi(): void {
        this.deps.titleHandler.showTitle();
        this.deps.uiManager.setAvatar(this.deps.puzzelConfig.getAvatar());
        this.deps.uiManager.clearActions();
        this.deps.uiManager.addMinimizeAction();
        this.deps.uiManager.addCloseAction().addListener((event) => {
            // Before the first message, or once the conversation has ended, there is nothing to leave; the chat just closes.
            if (!this.hasConversation() || this.deps.chatHandler.isSessionEnded()) {
                return;
            }

            // The chat stays open, so the user sees that the conversation ended and can save it as a PDF or email it.
            event.preventDefault();
            this.deps.chatHandler.setBannerContent(this.deps.bannerDataManager.getUserLeftContent());
            this.deps.chatHandler.displayBanner(true);
            this.deps.chatHandler.endSession();
            this.deps.puzzelConversationManager.sendUserLeaveEvent();
            this.deps.chatHandler.addInfo(this.deps.infoDataManager.getUserLeftInfoContent());
        });
    }

    private resetStoredConversation(): void {
        this.deps.conversationStorageManager.clearLocalStorage();
        this.deps.puzzelConversationManager.resetConversationId();
    }

    private async startMetaDataListener(): Promise<void> {
        await this.deps.puzzelConversationManager.listenForMetaData((data) => {
            if (data?.type === "participantLeaveEvent") {
                this.deps.chatHandler.endSession();
            }
            this.deps.typingIndicatorHandler.handleMetaDataEvent(data);
            this.deps.agentLeftHandler.handleMetaDataEvent(data);
            this.deps.agentJoinedHandler.handleMetaDataEvent(data);
        });
    }


    private async startConversationListener(): Promise<void> {
        await this.deps.puzzelConversationManager.listenForConversation((data) => {
            if (data?.type === "chat") {
                this.deps.conversationStorageManager.updateLastActivity();
            }

            this.deps.incomingMessageHandler.handleConversationEvent(data);
        });
    }

    private async startConversationStatusListener(): Promise<void> {
         await this.deps.puzzelConversationManager.listenForConversationStatus((updatedStatus) => {
             if (
                 updatedStatus.status !== PUZZEL_CHAT_STATUS.IN_QUEUE &&
                 updatedStatus.status !== PUZZEL_CHAT_STATUS.ALLOCATED
                ) {
                this.deps.puzzelConversationManager.stopListeningForConversationStatus();
            }

            this.deps.chatStatusHandler.handleStatusEvent(updatedStatus);
        });
    }

    private async authenticate(): Promise<AuthenticationData | null> {
        try {
            return await this.deps.puzzelAuthenticator.authenticate() ?? null;
        } catch (error) {
            console.error("Failed to authenticate with Puzzel.", error);
            return null;
        }
    }

    private async checkAvailability(): Promise<"available" | PuzzelUnavailableReason> {
        try {
            return await this.deps.puzzelAvailabilityManager.isAvailable() ? "available" : "unavailable";
        } catch (error) {
            console.error("Failed to verify chat availability.", error);
            return "failed";
        }
    }

    private async getChatStatus(): Promise<PuzzelConversationStatusResponse|null> {
        this.chatStatus = this.chatStatus ?? this.deps.chatStatusHandler.getStatus(await this.deps.puzzelConversationManager.getConversationStatus());

        return this.chatStatus;
    }
}

export default Puzzel;
