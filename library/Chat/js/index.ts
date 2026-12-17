import ChatInitializer from "./chatInitializer";
import { removeChat, showBubbleTriggers } from "./chat/helper/removeChat";
import Popover from "./popover/popover";
import {
	persistChatBubbleInitializeState,
	persistChatBubbleOpenState,
	shouldInitializeChatBubbleOnInit,
	shouldOpenChatBubbleOnInit,
} from "./chat/chatBubbleOpenState";

const bubbleStateListeners = new WeakMap<HTMLElement, EventListener>();

/**
 * Checks whether chat markup exists on the page before event listeners are registered.
 */
document.addEventListener("popover:initialized", (e: any) => {
	const popover = e.detail;

	if (popover.id !== "chat-global-root") return;

	const chatContainer = popover.element?.querySelector(
		"[data-js-municipio-chat-wrapper]",
	);
	const messageArea = popover.element?.querySelector("[data-js-message-area]");

	if (!chatContainer || !messageArea) return;

	new Popover(popover, chatContainer as HTMLElement, messageArea as HTMLElement);
});

document.addEventListener("chat:initialized", async (e: any) => {
	const chat = e.detail;

	if (!chat.getElement().hasAttribute("data-js-municipio-chat")) return;
	if (chat.getElement().hasAttribute("data-js-municipio-chat-bubble")) {
		return initChatBubble(chat);
	}

	initializeChat(chat);
});

/**
 * The bubble is rendered hidden. A cheap check on page load decides whether it is shown; the chat
 * itself is set up when the bubble is opened. With no assistant able to start, the bubble is removed.
 */
async function initChatBubble(chat: any) {
	const popover = getPopover();

	if (!popover) {
		await initializeChat(chat);
		return;
	}

	const initializer = new ChatInitializer(chat);

	if (!await initializer.hasAvailableAssistant()) {
		removeChat(chat.getElement());
		return;
	}

	showBubbleTriggers(popover.id);
	registerBubbleOpenStateListener(popover, chat);

	if (
		shouldOpenChatBubbleOnInit(chat) &&
		!popover.matches(":popover-open")
	) {
		popover.showPopover();
		await initializeChat(chat, initializer);
		return;
	}

	if (shouldInitializeChatBubbleOnInit(chat)) {
		await initializeChat(chat, initializer);
		persistChatBubbleInitializeState(chat, false);
		return;
	}

	const listener = async () => {
		popover.removeEventListener('toggle', listener);
		await initializeChat(chat, initializer);
	};

	popover.addEventListener('toggle', listener);
}

async function initializeChat(chat: any, initializer: ChatInitializerInterface = new ChatInitializer(chat)) {
	chat.getElement().classList.add('u-preloader');
	chat.getElement().classList.remove("u-visibility--hidden");
	await initializer.init();
	chat.getScrollContainer().scrollTop = chat.getScrollContainer().scrollHeight;
	chat.getElement().classList.remove('u-preloader');
}

function getPopover(): HTMLElement | null {
	const popover = document.querySelector(`#chat-global-root`);
	return popover ? (popover as HTMLElement) : null;
}

function registerBubbleOpenStateListener(popover: HTMLElement, chat: any): void {
	const existingListener = bubbleStateListeners.get(popover);

	if (existingListener) {
		popover.removeEventListener("toggle", existingListener);
	}

	const stateListener: EventListener = () => {
		persistChatBubbleOpenState(chat, popover.matches(":popover-open"));
	};

	popover.addEventListener("toggle", stateListener);
	bubbleStateListeners.set(popover, stateListener);
}