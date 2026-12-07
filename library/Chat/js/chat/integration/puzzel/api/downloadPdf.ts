import { PUZZEL_TRANSCRIPT_TEMPLATE_PATH } from "../enums";
import { throwErrorIfResponseNotOk } from "./helper/throwError";

/** Fetches the transcript of a conversation as a PDF. Puzzel sends no file name, so the caller picks one. */
class DownloadPdf implements DownloadPdfInterface {
    public constructor(
        private puzzelConfig: PuzzelConfigInterface,
        private puzzelAuthenticator: PuzzelAuthenticatorInterface,
    ) {
    }

    public async execute(conversationId: string): Promise<Blob> {
        const accessToken = await this.puzzelAuthenticator.getAccessToken();
        const query = new URLSearchParams({ templatePath: PUZZEL_TRANSCRIPT_TEMPLATE_PATH });

        const response = await fetch(`${this.puzzelConfig.getCommunicationUrl()}/api/template/downloadPdf/${encodeURIComponent(conversationId)}?${query}`, {
            method: "GET",
            headers: {
                "Accept": "application/pdf",
                "Authorization": `Bearer ${accessToken}`,
            },
        });

        await throwErrorIfResponseNotOk(response, "Failed to download the conversation as PDF");

        return response.blob();
    }
}

export default DownloadPdf;
