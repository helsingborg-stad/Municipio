import { getLocalizedString } from "../../helper/translations";

/**
 * Used when no assistant could be started. If assistants are configured, they all failed (e.g. closed
 * or unreachable), so the chat stays and tells the user. With no assistants configured, the chat is removed.
 */
class Null implements ChatIntegrationInterface {
    public constructor(
        private chat: any,
        private uiManager: ChatUiManagerInterface,
    ) {}

    public init(): Promise<this|false> {
        this.uiManager.clearActions();

        if (this.hasConfiguredAssistants()) {
            this.showError();
        } else {
            this.removeChatAndPopover();
        }

        return Promise.resolve(this);
    }

    private hasConfiguredAssistants(): boolean {
        try {
            const assistants = JSON.parse(this.chat?.getElement()?.dataset.jsChatAssistants || "[]");
            return Object.keys(assistants ?? {}).length > 0;
        } catch {
            return false;
        }
    }

    private showError(): void {
        this.uiManager.addMinimizeAction();
        this.chat.setBannerContent(
            document.createTextNode(getLocalizedString("errorMessage", "Something went wrong, please try again later")),
        );
        this.chat.showBanner();
        this.chat.disable();
    }

    private removeChatAndPopover(): void {
        const chatElement = this.chat?.getElement();

        if (!chatElement) {
            return;
        }

        const popoverElement = chatElement.closest("#chat-global-root, [popover]");

        // Only a chat inside a popover has a bubble trigger. A chat outside one (e.g. the
        // chat block) must never remove the global bubble button.
        if (popoverElement) {
            document
                .querySelectorAll("[data-js-municipio-chat-bubble-trigger]")
                .forEach((trigger) => {
                    if (trigger.getAttribute("popovertarget") === popoverElement.id) {
                        trigger.remove();
                    }
                });
            popoverElement.remove();
            return;
        }

        chatElement.closest("[data-js-municipio-chat-wrapper]")?.remove();
        chatElement.remove();
    }
}

export default Null;
