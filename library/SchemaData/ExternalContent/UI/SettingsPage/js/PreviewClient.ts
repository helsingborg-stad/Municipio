import { PreviewResponse, SettingsPageConfig, SourceSettings } from './types';

/**
 * Calls the endpoint that tests a source without syncing it.
 */
export default class PreviewClient {
	constructor(
		private config: Pick<SettingsPageConfig, 'ajaxUrl' | 'action' | 'nonce'>,
		private fetchFn: typeof fetch = (...args) => fetch(...args),
	) {}

	public async preview(settings: SourceSettings): Promise<PreviewResponse> {
		const body = new FormData();
		body.append('action', this.config.action);
		body.append('nonce', this.config.nonce);
		body.append('source', JSON.stringify(settings));

		const response = await this.fetchFn(this.config.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
		const json = await response.json().catch(() => null);

		if (json && typeof json === 'object' && 'data' in json && json.data && typeof json.data === 'object') {
			return json.success ? (json.data as PreviewResponse) : { ok: false, message: String(json.data.message ?? '') };
		}

		return { ok: false, message: `HTTP ${response.status}` };
	}
}
