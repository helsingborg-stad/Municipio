export enum PUZZEL_CHAT_STATUS {
    DISCONNECTED = "Disconnected",
    IN_QUEUE = "InQueue",
    ALLOCATED = "Allocated",
    CONNECTED = "Connected",
    FAILURE = "Failure"
}

/** Template selectors for the buttons shown in the banner once a conversation has ended. */
export enum PUZZEL_BANNER_BUTTON_SELECTOR {
    NEW_CHAT = "[data-js-new-chat]",
    CLEAR_CHAT = "[data-js-clear-chat]",
}

/** Template selector for the buttons shown in the footer once a conversation has ended. */
export const PUZZEL_CHAT_ENDED_ACTIONS_SELECTOR = "[data-js-chat-ended-actions]";

/** Template selectors for the buttons inside the chat ended footer. */
export enum PUZZEL_FOOTER_BUTTON_SELECTOR {
    GET_PDF = "[data-js-get-pdf]",
}

/** Stored Puzzel conversations are discarded after this long without any messages. */
export const PUZZEL_CONVERSATION_MAX_IDLE_MS = 60 * 60 * 1000;
