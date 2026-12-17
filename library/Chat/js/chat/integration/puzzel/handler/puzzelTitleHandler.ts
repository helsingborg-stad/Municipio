/**
 * Shows the name of the agent the user is chatting with as the chat title, or the assistant's
 * name until an agent with a name has joined. The name is remembered, since a resumed
 * conversation learns it from the history before the chat's UI is set up.
 */
class PuzzelTitleHandler implements PuzzelTitleHandlerInterface {
    private agentName: string | null = null;

    public constructor(
        private uiManager: ChatUiManagerInterface,
        private puzzelConfig: PuzzelConfigInterface,
    ) {
    }

    /** A missing or empty name keeps the current title. */
    public setAgentName(name: unknown): void {
        if (typeof name !== "string" || name.trim() === "") {
            return;
        }

        this.agentName = name.trim();
        this.showTitle();
    }

    public clearAgentName(): void {
        this.agentName = null;
        this.showTitle();
    }

    public showTitle(): void {
        this.uiManager.setTitle(this.agentName ?? this.puzzelConfig.getName());
    }
}

export default PuzzelTitleHandler;
