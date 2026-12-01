import { PUZZEL_CHAT_STATUS } from "../enums";

class PuzzelChatStatusHandler implements PuzzelChatStatusHandlerInterface {
    private latestStatus: PuzzelConversationStatusResponse|null = null;

    public constructor(
        private chatHandler: ChatHandlerInterface,
        private puzzelConversationManager: PuzzelConversationManagerInterface,
        private bannerDataManager: BannerDataManagerInterface
    ) {
    }

    public getCurrentStatus(statuses: PuzzelConversationStatusResponse[]): string|null {
        return this.getStatus(statuses)?.status ?? null;
    }

    public getQueuePosition(statuses: PuzzelConversationStatusResponse[]): number|null {
        return this.getCurrentStatus(statuses) === PUZZEL_CHAT_STATUS.IN_QUEUE && this.getStatus(statuses)?.queuePosition ? this.getStatus(statuses)!.queuePosition : null;
    }

    public getStatus(statuses: PuzzelConversationStatusResponse[]): PuzzelConversationStatusResponse|null {
        if (!statuses || statuses.length === 0) {
            return null;
        }

        this.latestStatus = statuses[statuses.length - 1];
        return this.latestStatus;
    }

    private handleDisconnected(): void {
        this.chatHandler.setBannerContent(this.bannerDataManager.getAgentLeftContent());
        this.chatHandler.displayBanner(true);
        this.chatHandler.endSession();
    }

    private handleInQueue(status: PuzzelConversationStatusResponse): void {
        this.enableQueueBanner(status.queuePosition);
    }

    private handleAllocated(): void {
        this.enableQueueBanner(1);
    }

    private enableQueueBanner(position: number): void {
        this.chatHandler.setBannerContent(this.bannerDataManager.getQueueBannerContent(position));
        this.chatHandler.displayBanner(true);
        this.chatHandler.enable();
    }

    private handleConnected(): void {
        this.chatHandler.displayBanner(false);
        this.chatHandler.enable();
    }

    /**
     * Ignored once the conversation has ended, e.g. after the user left: Puzzel still reports
     * "Connected" then, which would otherwise hide the banner saying the chat is inactive.
     */
    public handleStatusEvent(status: PuzzelConversationStatusResponse): void {
        if (!status || this.chatHandler.isSessionEnded()) {
            return;
        }

        switch (status.status) {
            case PUZZEL_CHAT_STATUS.FAILURE:
            case PUZZEL_CHAT_STATUS.DISCONNECTED:
                this.handleDisconnected();
                break;
            case PUZZEL_CHAT_STATUS.ALLOCATED:
                this.handleAllocated();
                break;
            case PUZZEL_CHAT_STATUS.IN_QUEUE:
                this.handleInQueue(status);
                break;
            case PUZZEL_CHAT_STATUS.CONNECTED:
                this.handleConnected();
                break;
        }
    }
}

export default PuzzelChatStatusHandler;