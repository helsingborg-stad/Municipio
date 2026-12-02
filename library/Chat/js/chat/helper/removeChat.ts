/**
 * Removes a chat from the page. A chat in a popover is removed with its popover and bubble trigger.
 * A chat outside one (e.g. the chat block) must never remove the global bubble trigger.
 */
export function removeChat(chatElement: HTMLElement | null | undefined): void {
    if (!chatElement) {
        return;
    }

    const popoverElement = chatElement.closest("#chat-global-root, [popover]");

    if (popoverElement) {
        getBubbleTriggers(popoverElement.id).forEach((trigger) => trigger.remove());
        popoverElement.remove();
        return;
    }

    chatElement.closest("[data-js-municipio-chat-wrapper]")?.remove();
    chatElement.remove();
}

/** The bubble trigger is rendered hidden, and shown once an assistant is known to be able to start. */
export function showBubbleTriggers(popoverId: string): void {
    getBubbleTriggers(popoverId).forEach((trigger) => trigger.classList.remove("u-display--none"));
}

function getBubbleTriggers(popoverId: string): HTMLElement[] {
    return Array.from(document.querySelectorAll<HTMLElement>("[data-js-municipio-chat-bubble-trigger]"))
        .filter((trigger) => trigger.getAttribute("popovertarget") === popoverId);
}
