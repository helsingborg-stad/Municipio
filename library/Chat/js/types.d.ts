export {};

declare global {
	interface MunicipioChatLocale {
		errorMessage: string;
		chatClosed: string;
		messageNotSent: string;
		queuePosition: string;
		agentLeftChatInactive: string;
		userLeftChatInactive: string;
		waitingForAgent: string;
		agent: string;
		agentJoinedChat: string;
		agentLeftChat: string;
		userLeftChat: string;
		mailSent: string;
		mailNotSent: string;
	}

	const municipioChatLocale: MunicipioChatLocale;

	interface WpApiSettings {
		root: string;
		nonce?: string;
		refreshNonce?: (nonce?: string) => Promise<string | null>;
	}

	const wpApiSettings: WpApiSettings;

	type AvailableAssistants = {
		[key: string]: string;
	}

	type ChatRole = "user" | "assistant";

	type ChatEvent =
		| { type: "text"; content: string }
		| { type: "tool_call" }
		| { type: "done" };

	interface ChatSession {
		ask(message: string): AsyncGenerator<ChatEvent>;
		clearSessionForAssistant(assistantId: string): void;
	}

	interface ChatSessionConfig {
		assistantName: string | null;
		apiRoot: string;
		persistSession?: boolean;
		fetchImpl?: typeof fetch;
	}

	interface ChatIntegrationFactory {
		async create(chat: any, uiManager: ChatUiManagerInterface, name: string, chatTemplate: HTMLTemplateElement | null): Promise<ChatIntegrationInterface|false>;
	}

	interface ChatInitializerInterface {
		init(name?: string|null): Promise<boolean>;
		hasAvailableAssistant(): Promise<boolean>;
	}

	interface ChatIntegrationInterface {
		init(): Promise<this|false>;
		/**
		 * A cheap check, run on page load, of whether the integration can start; init() runs when the
		 * chat is opened. Integrations without it are counted as able to start.
		 */
		canStart?(): Promise<boolean>;
	}
}