class PuzzelAgentJoinedHandler implements MetaDataHandler {
	public constructor(
		private chatHandler: ChatHandlerInterface,
		private infoDataManager: InfoDataManagerInterface,
		private titleHandler: PuzzelTitleHandlerInterface,
	) {
	}

	public handleMetaDataEvent(data: PuzzelMetaDataEvent): boolean {
		if (!data || data.senderRole !== "agent" || data.type !== "participantJoinEvent") {
            return false;
        }

		this.titleHandler.setAgentName(data.senderName);
		this.chatHandler.displayBanner(false);
		this.chatHandler.addInfo(this.infoDataManager.getAgentJoinedInfoContent(data.senderName));
		this.chatHandler.enable();
        return true;
	}
}

export default PuzzelAgentJoinedHandler;
