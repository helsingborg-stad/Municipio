class PuzzelChatHistoryHandler implements PuzzelChatHistoryHandlerInterface {
    public constructor(
        private chatHandler: ChatHandlerInterface,
        private infoDataManager: InfoDataManagerInterface,
        private bannerDataManager: BannerDataManagerInterface,
        private titleHandler: PuzzelTitleHandlerInterface,
    ) {}

    public load(conversationEvents: PuzzelConversationEvent[], metaDataEvents: PuzzelMetaDataEvent[]): void {
        const filteredMetaDataEvents = this.filterMetaDataEvents(metaDataEvents);

        if (filteredMetaDataEvents.some(event => event.type === 'participantLeaveEvent')) {
            this.chatHandler.endSession();
        }

        if (filteredMetaDataEvents.some(event => event.type === 'participantLeaveEvent' && event.senderRole === 'visitor')) {
            this.chatHandler.setBannerContent(this.bannerDataManager.getUserLeftContent());
            this.chatHandler.displayBanner(true);
        }

        const allEventsSorted = [...conversationEvents, ...filteredMetaDataEvents].sort((a, b) => new Date(a.createdAt).getTime() - new Date(b.createdAt).getTime());
        allEventsSorted.forEach(event => {
            if (event.type === 'chat') {
                const message = typeof event.message === 'string' ? event.message : '';

                this.chatHandler.addMessage(
                    message,
                    event.senderRole === 'agent' ? true : false,
                );
            } else {
                if (event.type === 'participantJoinEvent' && event.senderRole === 'agent') {
                    this.titleHandler.setAgentName(event.senderName);
                }

                const info = this.infoDataManager.getInfoContentFromType(event.type, event.senderRole, event.senderName);

                if (info) {
                    this.chatHandler.addInfo(info);
                }
            }
        });

    }

    private filterMetaDataEvents(metaDataEvents: PuzzelMetaDataEvent[]): PuzzelMetaDataEvent[] {
        const filteredMetaDataEvents = metaDataEvents.filter(
            (event) => event.type !== "typingEvent"
                && (event.senderRole !== "visitor" || event.type === "participantLeaveEvent"),
        );

        return filteredMetaDataEvents;
    }
}

export default PuzzelChatHistoryHandler;