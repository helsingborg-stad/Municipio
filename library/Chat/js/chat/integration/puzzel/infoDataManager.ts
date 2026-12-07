import { getLocalizedString } from "../../helper/translations";

/** Builds the localized info text added to the chat when participants join or leave. */
class InfoDataManager implements InfoDataManagerInterface {
    public getWaitingForAgentInfoContent(): string {
        return getLocalizedString("waitingForAgent", "Waiting for an agent");
    }

    /** Names the agent, or says "Agent" when Puzzel sent no name. */
    public getAgentJoinedInfoContent(agentName?: unknown): string {
        return this.withAgentName(getLocalizedString("agentJoinedChat", "%s has joined the chat"), agentName);
    }

    /** Names the agent, or says "Agent" when Puzzel sent no name. */
    public getAgentLeftInfoContent(agentName?: unknown): string {
        return this.withAgentName(getLocalizedString("agentLeftChat", "%s has left the chat"), agentName);
    }

    public getUserLeftInfoContent(): string {
        return getLocalizedString("userLeftChat", "User has left the chat");
    }

    public getMailSentInfoContent(): string {
        return getLocalizedString("mailSent", "The conversation has been sent to your email");
    }

    public getMailNotSentInfoContent(): string {
        return getLocalizedString("mailNotSent", "The conversation could not be sent to your email, please try again");
    }

    /** Returns the info text for a Puzzel event, or null if the event shows no info. */
    public getInfoContentFromType(type: string, senderRole: string = "agent", senderName?: unknown): string | null {
        switch (type) {
            case "participantJoinEvent":
                return senderRole === "agent" ? this.getAgentJoinedInfoContent(senderName) : null;
            case "participantLeaveEvent":
                return senderRole === "agent" ? this.getAgentLeftInfoContent(senderName) : this.getUserLeftInfoContent();
            default:
                return null;
        }
    }

    private withAgentName(text: string, agentName: unknown): string {
        const name = typeof agentName === "string" && agentName.trim() !== ""
            ? agentName.trim()
            : getLocalizedString("agent", "Agent");

        // A function replacement, so a "$" in the name is not read as a replacement pattern.
        return text.replace("%s", () => name);
    }
}

export default InfoDataManager;
