import DownloadPdf from "./api/downloadPdf";
import GetConversation from "./api/getConversation";
import GetChatOpen from "./api/getChatOpen";
import GetQueueInfo from "./api/getQueueInfo";
import GetConversationStatus from "./api/getConversationStatus";
import GetMetaData from "./api/getMetaData";
import SendMetadata from "./api/sendMetadata";
import SendEmail from "./api/sendEmail";
import SendUserMessage from "./api/sendUserMessage";
import StartConversation from "./api/startConversation";
import ConversationStorageManager from "./authentication/conversationStorageManager";
import PuzzelAuthenticator from "./authentication/puzzelAuthenticator";
import ChatHandler from "./handler/chatHandler";
import PuzzelAgentJoinedHandler from "./handler/puzzelAgentJoinedHandler";
import PuzzelTitleHandler from "./handler/puzzelTitleHandler";
import PuzzelAgentLeftHandler from "./handler/puzzelAgentLeftHandler";
import PuzzelChatHistoryHandler from "./handler/puzzelChatHistoryHandler";
import PuzzelChatStatusHandler from "./handler/puzzelChatStatusHandler";
import PuzzelIncomingMessageHandler from "./handler/puzzelIncomingMessageHandler";
import PuzzelOutgoingChatHandler from "./handler/puzzelOutgoingChatHandler";
import PuzzelTypingIndicatorHandler from "./handler/puzzelTypingIndicatorHandler";
import Puzzel from "./puzzel";
import PuzzelAvailabilityManager from "./puzzelAvailabilityManager";
import CachedPuzzelAvailability from "./cachedPuzzelAvailability";
import { SESSION_ID_KEY } from "../../enums";
import PuzzelConversationManager from "./puzzelConversationManager";
import BannerDataManager from "./bannerDataManager";
import FooterDataManager from "./footerDataManager";
import InfoDataManager from "./infoDataManager";

export function createPuzzel(
    chat: any,
    uiManager: ChatUiManagerInterface,
    puzzelConfig: PuzzelConfigInterface,
    name: string,
    chatTemplate: HTMLTemplateElement | null,
): ChatIntegrationInterface {
    const conversationStorageManager = new ConversationStorageManager();
    const puzzelAuthenticator = new PuzzelAuthenticator(puzzelConfig, conversationStorageManager);

    const puzzelAvailabilityManager = new PuzzelAvailabilityManager(
        new GetChatOpen(puzzelConfig, puzzelAuthenticator),
        new GetQueueInfo(puzzelConfig, puzzelAuthenticator),
    );

    const cachedAvailability = new CachedPuzzelAvailability(
        puzzelAvailabilityManager,
        `${SESSION_ID_KEY.PUZZEL_AVAILABILITY}:${puzzelConfig.getCustomerId()}:${puzzelConfig.getVisualQueueId()}`,
    );

    const puzzelConversationManager = new PuzzelConversationManager(
        new StartConversation(puzzelConfig, puzzelAuthenticator),
        new SendMetadata(puzzelConfig, puzzelAuthenticator),
        new GetMetaData(puzzelConfig, puzzelAuthenticator),
        new GetConversation(puzzelConfig, puzzelAuthenticator),
        new SendUserMessage(puzzelConfig, puzzelAuthenticator),
        new GetConversationStatus(puzzelConfig, puzzelAuthenticator),
        new DownloadPdf(puzzelConfig, puzzelAuthenticator),
        new SendEmail(puzzelConfig, puzzelAuthenticator),
        conversationStorageManager,
    );

    const bannerDataManager = new BannerDataManager(chatTemplate);
    const footerDataManager = new FooterDataManager(chatTemplate);
    const infoDataManager = new InfoDataManager();
    const chatHandler = new ChatHandler(chat);
    const puzzelTypingIndicatorHandler = new PuzzelTypingIndicatorHandler(chatHandler);
    const titleHandler = new PuzzelTitleHandler(uiManager, puzzelConfig);

    return new Puzzel({
        puzzelAuthenticator,
        puzzelAvailabilityManager,
        cachedAvailability,
        puzzelConversationManager,
        conversationStorageManager,
        typingIndicatorHandler: puzzelTypingIndicatorHandler,
        incomingMessageHandler: new PuzzelIncomingMessageHandler(chatHandler, puzzelTypingIndicatorHandler),
        outgoingChatHandler: new PuzzelOutgoingChatHandler(chatHandler, puzzelConversationManager),
        agentLeftHandler: new PuzzelAgentLeftHandler(chatHandler, bannerDataManager, infoDataManager),
        agentJoinedHandler: new PuzzelAgentJoinedHandler(chatHandler, infoDataManager, titleHandler),
        chatHistoryHandler: new PuzzelChatHistoryHandler(chatHandler, infoDataManager, bannerDataManager, titleHandler),
        titleHandler,
        chatStatusHandler: new PuzzelChatStatusHandler(chatHandler, puzzelConversationManager, bannerDataManager),
        chatHandler,
        uiManager,
        puzzelConfig,
        bannerDataManager,
        footerDataManager,
        infoDataManager,
    });
}