import { removeChat } from "../../helper/removeChat";
import { getLocalizedString } from "../../helper/translations";

/**
 * Used when no assistant could be started. If assistants are configured, they all failed (e.g. one
 * passed the check on page load but was closed by the time the chat was opened), so the chat stays
 * and tells the user. With no assistants configured, the chat is removed.
 */
class Null implements ChatIntegrationInterface {
    public constructor(
        private chat: any,
        private uiManager: ChatUiManagerInterface,
    ) {}

    public init(): Promise<this|false> {
        this.uiManager.clearActions();

        const firstAssistantKey = this.getFirstAssistantKey();

        if (firstAssistantKey) {
            this.setHeading(firstAssistantKey);
            this.showError();
        } else {
            removeChat(this.chat?.getElement());
        }

        return Promise.resolve(this);
    }

    private getFirstAssistantKey(): string | null {
        try {
            const assistants = JSON.parse(this.chat?.getElement()?.dataset.jsChatAssistants || "[]");
            return Object.keys(assistants ?? {})[0] ?? null;
        } catch {
            return null;
        }
    }

    /** Shows the first assistant's name and avatar, so the heading matches the one the user expected. */
    private setHeading(assistantKey: string): void {
        const chatElement: HTMLElement = this.chat.getElement();
        const name = chatElement.getAttribute(`data-js-chat-${assistantKey}-name`);

        if (name) {
            this.uiManager.setTitle(name);
        }

        this.uiManager.setAvatar(chatElement.getAttribute(`data-js-chat-${assistantKey}-avatar`) || null);
    }

    private showError(): void {
        this.uiManager.addMinimizeAction();
        this.chat.setBannerContent(
            document.createTextNode(getLocalizedString("errorMessage", "Something went wrong, please try again later")),
        );
        this.chat.showBanner();
        this.chat.disable();
    }
}

export default Null;
