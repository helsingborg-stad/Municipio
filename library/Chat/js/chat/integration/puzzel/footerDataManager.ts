import { PUZZEL_CHAT_ENDED_ACTIONS_SELECTOR } from "./enums";

/** Builds the content shown in the chat footer. */
class FooterDataManager implements FooterDataManagerInterface {
    public constructor(private chatTemplate: HTMLTemplateElement | null = null) {
    }

    /** The PDF and mail buttons, or null when the template doesn't have them. */
    public getChatEndedContent(): Node | null {
        return this.chatTemplate?.content.querySelector(PUZZEL_CHAT_ENDED_ACTIONS_SELECTOR)?.cloneNode(true) ?? null;
    }
}

export default FooterDataManager;
