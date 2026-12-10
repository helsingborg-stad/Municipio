import { Translate, describeRule, describeSource, fingerprint, formatNumber, operatorSymbol } from './describe';
import { el } from './dom';
import PreviewClient from './PreviewClient';
import { getFieldsContainer, readSourceLabels, readSourceSettings } from './readSourceSettings';
import { renderPreview } from './renderPreview';
import { PreviewResponse } from './types';

type Status = 'untested' | 'loading' | 'ok' | 'error' | 'stale';

let idCounter = 0;

/**
 * Adds a summary header, rule chips, collapsing and a test button to one source row.
 */
export default class SourceRow {
	public static readonly COLLAPSED_CLASS = 'mun-ec-row--collapsed';

	private toggleButton: HTMLButtonElement;
	private title: HTMLElement;
	private postType: HTMLElement;
	private meta: HTMLElement;
	private status: HTMLElement;
	private testButton: HTMLButtonElement;
	private chips: HTMLElement;
	private result: HTMLElement;
	private testedFingerprint: string | null = null;
	private lastStatus: Status = 'untested';
	private lastResponse: PreviewResponse | null = null;

	constructor(
		public readonly row: HTMLElement,
		private client: PreviewClient,
		private t: Translate,
		collapsed: boolean,
	) {
		const fields = getFieldsContainer(row);
		const resultId = `mun-ec-result-${++idCounter}`;

		this.title = el('span', { class: 'mun-ec-header__title' });
		this.postType = el('code', { class: 'mun-ec-header__post-type' });
		this.meta = el('span', { class: 'mun-ec-header__meta' });
		this.toggleButton = el('button', { type: 'button', class: 'mun-ec-header__toggle', 'aria-expanded': 'true' }, [
			el('span', { class: 'mun-ec-header__chevron', 'aria-hidden': 'true' }),
			el('span', { class: 'mun-ec-header__text' }, [el('span', { class: 'mun-ec-header__line' }, [this.title, this.postType]), this.meta]),
		]);
		this.status = el('span', { class: 'mun-ec-status' });
		this.testButton = el('button', { type: 'button', class: 'button', 'aria-controls': resultId }, [t('testSource')]);
		this.chips = el('div', { class: 'mun-ec-chips' });
		this.result = el('div', { class: 'mun-ec-result', id: resultId, 'aria-live': 'polite', hidden: '' });

		const header = el('div', { class: 'mun-ec-header' }, [
			el('div', { class: 'mun-ec-header__bar' }, [this.toggleButton, this.status, this.testButton]),
			this.chips,
			this.result,
		]);

		(fields ?? row).prepend(header);
		row.classList.add('mun-ec-row');

		this.toggleButton.addEventListener('click', () => this.setCollapsed(!this.isCollapsed()));
		this.testButton.addEventListener('click', () => void this.test());

		this.setCollapsed(collapsed);
		this.setStatus('untested');
		this.refresh();
	}

	public isCollapsed(): boolean {
		return this.row.classList.contains(SourceRow.COLLAPSED_CLASS);
	}

	public setCollapsed(collapsed: boolean): void {
		this.row.classList.toggle(SourceRow.COLLAPSED_CLASS, collapsed);
		this.toggleButton.setAttribute('aria-expanded', String(!collapsed));
	}

	/**
	 * Update the header from the current form values.
	 */
	public refresh(): void {
		const settings = readSourceSettings(this.row);
		const labels = readSourceLabels(this.row);

		this.title.textContent = settings.post_type ? labels.postType : this.t('newSource');
		this.postType.textContent = settings.post_type;
		this.postType.hidden = settings.post_type === '' || settings.post_type === labels.postType;
		this.meta.textContent = describeSource(settings, labels, this.t).join(' · ');

		this.chips.replaceChildren(
			...(settings.rules.length > 1
				? [el('span', { class: 'mun-ec-chips__relation' }, [this.t(settings.rules_relation === 'AND' ? 'relationAllLabel' : 'relationAnyLabel')])]
				: []),
			...settings.rules.map((rule) =>
				el('span', { class: 'mun-ec-chip', title: describeRule(rule) }, [
					el('code', {}, [rule.property_path || '?']),
					` ${operatorSymbol(rule.operator)} `,
					`“${rule.value}”`,
				]),
			),
		);
		this.chips.hidden = settings.rules.length === 0;

		if (this.testedFingerprint !== null && this.testedFingerprint !== fingerprint(settings) && this.lastStatus !== 'loading') {
			this.setStatus('stale');
		} else if (this.testedFingerprint !== null && this.testedFingerprint === fingerprint(settings) && this.lastStatus === 'stale') {
			this.setStatus(this.lastResponse?.ok ? 'ok' : 'error');
		}
	}

	/**
	 * Test the source with the current form values.
	 */
	public async test(): Promise<void> {
		const settings = readSourceSettings(this.row);
		this.testedFingerprint = fingerprint(settings);
		this.setStatus('loading');
		this.testButton.disabled = true;
		this.result.hidden = false;
		this.result.replaceChildren(el('p', { class: 'mun-ec-result__loading' }, [this.t('testing')]));

		let response: PreviewResponse;
		try {
			response = await this.client.preview(settings);
		} catch (error) {
			response = { ok: false, message: error instanceof Error ? error.message : this.t('unknownError') };
		}

		this.lastResponse = response;
		this.testButton.disabled = false;
		this.result.replaceChildren(renderPreview(response, this.t));
		this.setStatus(response.ok ? 'ok' : 'error');
		this.refresh();
	}

	private setStatus(status: Status): void {
		this.lastStatus = status;
		this.status.className = `mun-ec-status mun-ec-status--${status}`;
		this.result.classList.toggle('mun-ec-result--stale', status === 'stale');

		const response = this.lastResponse;
		this.status.textContent = {
			untested: this.t('statusUntested'),
			loading: this.t('statusTesting'),
			ok: response?.ok ? this.t('statusObjects', formatNumber(response.matched)) : '',
			error: this.t('statusError'),
			stale: this.t('statusStale'),
		}[status];
	}
}
