import { Translate, formatNumber } from './describe';
import { el } from './dom';
import { PreviewResponse } from './types';

/**
 * Render a successful or failed test result.
 */
export const renderPreview = (response: PreviewResponse, t: Translate): HTMLElement => {
	if (!response.ok) {
		return el('div', { class: 'mun-ec-result__error' }, [
			el('strong', {}, [response.message || t('unknownError')]),
			response.errors?.length ? el('ul', {}, response.errors.map((error) => el('li', {}, [error]))) : null,
		]);
	}

	const percent = response.total > 0 ? Math.max(response.matched > 0 ? 1 : 0, Math.round((100 * response.matched) / response.total)) : 0;
	const bar = el('div', { class: 'mun-ec-result__bar', 'aria-hidden': 'true' }, [el('span', { style: `width: ${percent}%` })]);

	return el('div', { class: 'mun-ec-result__ok' }, [
		el('p', { class: 'mun-ec-result__count' }, [
			el('strong', {}, [formatNumber(response.matched)]),
			' ',
			t('matchedOfTotal', formatNumber(response.total)),
		]),
		bar,
		response.query
			? el('p', { class: 'mun-ec-result__query' }, [t('generatedQuery'), ' ', el('code', {}, [response.query])])
			: null,
		response.matched === 0 ? el('p', {}, [t('noMatches')]) : null,
		response.samples.length > 0 ? el('p', { class: 'mun-ec-result__heading' }, [t('samplesHeading', response.samples.length)]) : null,
		response.samples.length > 0
			? el(
					'ul',
					{ class: 'mun-ec-samples' },
					response.samples.map((sample) =>
						el('li', {}, [
							el('details', {}, [
								el('summary', {}, [
									el('span', { class: 'mun-ec-samples__name' }, [sample.name || t('untitled')]),
									sample.id ? el('code', {}, [sample.id]) : null,
								]),
								el('pre', {}, [JSON.stringify(sample.data, null, 2)]),
							]),
						]),
					),
				)
			: null,
	]);
};
