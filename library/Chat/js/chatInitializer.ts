import ActionFactory from "./chat/feature/actions/actionFactory";
import ChatUiManager from "./chat/feature/ui/chatUiManager";
import NullChatUiManager from "./chat/feature/ui/nullChatUiManager";

const integrationFactoryLoaders: ChatIntegrationFactoryLoaders = {
	eneo: () => import("./chat/integration/eneo/eneoFactory"),
	puzzel: () => import("./chat/integration/puzzel/puzzelFactory"),
	null: () => import("./chat/integration/null/nullFactory"),
};

class ChatInitializer implements ChatInitializerInterface {
	private activeIntegration: string | null = null;
	private availableAssistants: AvailableAssistants = {};
	private chatTemplate: HTMLTemplateElement | null = null;
	private actionsContainer: HTMLElement | null = null;
	private chatTitleElement: HTMLElement | null = null;
	private chatHeadingAreaElement: HTMLElement | null = null;
	private createdIntegrations: {[key: string]: ChatIntegrationInterface} = {};
	/** Integrations created for the page-load check, reused when the chat is opened. */
	private checkedIntegrations: {[key: string]: ChatIntegrationInterface} = {};
	private uiManager: ChatUiManagerInterface | null = null;

	public constructor(private chat: any) {
		this.availableAssistants = this.getAvailableAssistants(chat);
		this.chatTemplate = this.chat.getElement().querySelector('[data-js-municipio-chat-template]');
		this.actionsContainer = this.chat.getElement().querySelector('[data-js-chat-actions]');
		this.chatTitleElement = this.chat.getElement().querySelector('[data-js-chat-title]');
		this.chatHeadingAreaElement = this.chat.getElement().querySelector('[data-js-chat-heading-area]');
	}

	/**
	 * The cheap check run on page load: whether any assistant, other than the null chat, can start.
	 * The assistants are set up later, by init(), when the chat is opened.
	 */
	public async hasAvailableAssistant(): Promise<boolean> {
		for (const assistantName of Object.keys(this.availableAssistants)) {
			if (this.availableAssistants[assistantName] !== "null" && await this.canStart(assistantName)) {
				return true;
			}
		}

		return false;
	}

	public async init(name: string|null = null): Promise<boolean> {
		const chatUiManager = this.getUiManager();

		if (name !== null) {
			const assistantName = name.toLowerCase();

			if (!this.availableAssistants[assistantName]) {
				return false;
			}

			return this.initializeAssistant(assistantName, chatUiManager);
		}

		for (const assistantName of Object.keys(this.availableAssistants)) {
			const initialized = await this.initializeAssistant(assistantName, chatUiManager);
			if (initialized) {
				return true;
			}
		}

		return false;
	}

	private async canStart(assistantName: string): Promise<boolean> {
		const integration = this.availableAssistants[assistantName];
		const created = await this.tryCreateIntegration(integration, this.chat, this.getUiManager(), assistantName);

		if (!created) {
			return false;
		}

		this.checkedIntegrations[assistantName] = created;

		try {
			return await created.canStart?.() ?? true;
		} catch (error) {
			console.warn(`Chat integration "${integration}" failed its availability check`, error);
			return false;
		}
	}

	private getUiManager(): ChatUiManagerInterface {
		this.uiManager ??= this.createUiManager();
		return this.uiManager;
	}

	/**
	 * Only the chat bubble has a header with actions. Other chats (e.g. the chat block) get
	 * a UI manager that ignores title, avatar and action calls.
	 */
	private createUiManager(): ChatUiManagerInterface {
		if (!this.isBubble() || !this.actionsContainer || !this.chatTemplate) {
			return new NullChatUiManager();
		}

		const actionFactory = new ActionFactory(this.actionsContainer, this.chatTemplate, this.chat);

		return new ChatUiManager(
			actionFactory,
			this.actionsContainer,
			this.chatTitleElement,
			this.chatTemplate,
			this.chatHeadingAreaElement,
		);
	}

	private isBubble(): boolean {
		return this.chat.getElement().hasAttribute('data-js-municipio-chat-bubble');
	}

	private async initializeAssistant(
		assistantName: string,
		chatUiManager: ChatUiManagerInterface,
	): Promise<boolean> {
		if (assistantName === this.activeIntegration) {
			return true;
		}

		const integration = this.availableAssistants[assistantName];
		try {
			const created = this.takeCheckedIntegration(assistantName)
				?? await this.tryCreateIntegration(integration, this.chat, chatUiManager, assistantName);

			if (!created) {
				return false;
			}

			const initialized = await created.init();
			if (!initialized) {
				return false;
			}

			this.createdIntegrations[assistantName] = created;
			this.activeIntegration = assistantName;

			return true;
		} catch (error) {
			console.warn(`Chat integration "${integration}" failed to initialize`, error);
			return false;
		}
	}

	private takeCheckedIntegration(assistantName: string): ChatIntegrationInterface | null {
		const checked = this.checkedIntegrations[assistantName] ?? null;
		delete this.checkedIntegrations[assistantName];

		return checked;
	}

	private async tryCreateIntegration(
		integration: string,
		chat: any,
		chatUiManager: ChatUiManagerInterface,
		assistantName: string,
	): Promise<ChatIntegrationInterface|false> {
		try {
			const loader = integrationFactoryLoaders[integration as ChatIntegrationName];

			if (!loader) {
				console.warn(`Chat integration "${integration}" is not in the allowlist`);
				return false;
			}

			const factory = (await loader()).default;

			const instance = new factory();
			const created: ChatIntegrationInterface|false = await instance.create(chat, chatUiManager, assistantName, this.chatTemplate);

			return created;
		} catch (error) {
			console.warn(`Chat integration "${integration}" could not be loaded`, error);
			return false;
		}
	}

	private getAvailableAssistants(chat: any): AvailableAssistants {
		const jsonAssistants = chat.getElement().dataset.jsChatAssistants ?? null;
		const assistants = JSON.parse(jsonAssistants || "[]");

		assistants.null = 'null';

		return assistants;
	}
}

export default ChatInitializer;