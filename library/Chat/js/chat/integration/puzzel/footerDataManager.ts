import { PUZZEL_CHAT_ENDED_ACTIONS_SELECTOR, PUZZEL_MAIL_FORM_SELECTOR } from "./enums";

/** Builds the content shown in the chat footer. */
class FooterDataManager implements FooterDataManagerInterface {
    public constructor(private chatTemplate: HTMLTemplateElement | null = null) {
    }

    /** The PDF and mail buttons, or null when the template doesn't have them. */
    public getChatEndedContent(): Node | null {
        return this.getTemplateNode(PUZZEL_CHAT_ENDED_ACTIONS_SELECTOR);
    }

    /** The form asking for the email to send the conversation to, or null when the template doesn't have it. */
    public getMailFormContent(): Node | null {
        return this.getTemplateNode(PUZZEL_MAIL_FORM_SELECTOR);
    }

    private getTemplateNode(selector: string): Node | null {
        return this.chatTemplate?.content.querySelector(selector)?.cloneNode(true) ?? null;
    }
}

export default FooterDataManager;
