import { getLocalizedString } from "../../helper/translations";
import { PUZZEL_BANNER_BUTTON_SELECTOR } from "./enums";

/** Builds the localized text shown in the chat banner. */
class BannerDataManager implements BannerDataManagerInterface {
    public constructor(private chatTemplate: HTMLTemplateElement | null = null) {
    }

    public getQueueBannerContent(position: number): Node {
        const queuePositionLabel = getLocalizedString("queuePosition", "Queue position");

        return document.createTextNode(`${queuePositionLabel}: ${position}`);
    }

    public getAgentLeftContent(): Node {
        const text = document.createTextNode(
            getLocalizedString(
                "agentLeftChatInactive",
                "The agent has left and the chat is now inactive",
            )
        );

        return this.buildNode(text, this.getNewChatButton(), this.getClearChatButton());
    }

    public getErrorBannerContent(): Node {
        const text = getLocalizedString("errorMessage", "Something went wrong, please try again later");
        return document.createTextNode(text);
    }

    private buildNode(...nodes: Node[]): DocumentFragment {
        const fragment = document.createDocumentFragment();

        nodes.forEach(node => {
            fragment.appendChild(node.cloneNode(true));
        });

        return fragment;
    }

    public getNewChatButton(): Node {
        return this.getTemplateNode(PUZZEL_BANNER_BUTTON_SELECTOR.NEW_CHAT);
    }

    public getClearChatButton(): Node {
        return this.getTemplateNode(PUZZEL_BANNER_BUTTON_SELECTOR.CLEAR_CHAT);
    }

    private getTemplateNode(selector: string): Node {
        const node = this.chatTemplate?.content.querySelector(selector);

        if (!node) {
            return document.createTextNode("");
        }

        return node.cloneNode(true);
    }
}

export default BannerDataManager;
