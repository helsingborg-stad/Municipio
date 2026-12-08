import { PUZZEL_TRANSCRIPT_TEMPLATE_PATH } from "../enums";
import { throwErrorIfResponseNotOk } from "./helper/throwError";

/**
 * Asks Puzzel to email the transcript of a conversation. Puzzel only queues the email (202 Accepted),
 * so a resolved promise does not mean the email was delivered.
 */
class SendEmail implements SendEmailInterface {
    public constructor(
        private puzzelConfig: PuzzelConfigInterface,
        private puzzelAuthenticator: PuzzelAuthenticatorInterface,
    ) {
    }

    public async execute(conversationId: string, to: string): Promise<void> {
        const accessToken = await this.puzzelAuthenticator.getAccessToken();

        const response = await fetch(`${this.puzzelConfig.getCommunicationUrl()}/api/template/sendEmail`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": `Bearer ${accessToken}`,
                },
                body: JSON.stringify({
                    "id": conversationId,
                    "templatePath": PUZZEL_TRANSCRIPT_TEMPLATE_PATH,
                    "custom": false,
                    "to": to,
                }),
            },
        );

        await throwErrorIfResponseNotOk(response, "Failed to email the conversation");
    }
}

export default SendEmail;
