import { createTranslate } from './describe';
import { el } from './dom';
import PreviewClient from './PreviewClient';
import SourceRow from './SourceRow';
import { SettingsPageConfig } from './types';

declare global {
	interface Window {
		municipioExternalContentSettings?: SettingsPageConfig;
		acf?: { addAction: (name: string, callback: (...args: any[]) => void) => void };
	}
}

const SOURCES_FIELD = '.acf-field[data-key="field_66da923803552"]';

/**
 * Get the source rows of the sources repeater, not rows of the nested rules repeater.
 */
const getSourceRows = (field: Element): HTMLElement[] =>
	Array.from(field.querySelectorAll<HTMLElement>('.acf-row:not(.acf-clone)')).filter(
		(row) => row.parentElement?.closest('.acf-field') === field,
	);

export const init = (config: SettingsPageConfig, field: HTMLElement): void => {
	const t = createTranslate(config.i18n);
	const client = new PreviewClient(config);
	const rows = new Map<HTMLElement, SourceRow>();

	const enhance = (row: HTMLElement, collapsed: boolean) => {
		if (!rows.has(row)) {
			rows.set(row, new SourceRow(row, client, t, collapsed));
		}
	};

	const refreshAll = () => {
		rows.forEach((sourceRow, row) => (row.isConnected ? sourceRow.refresh() : rows.delete(row)));
		getSourceRows(field).forEach((row) => enhance(row, false));
	};

	const existingRows = getSourceRows(field);
	existingRows.forEach((row) => enhance(row, existingRows.length > 1));

	const button = (label: string, onClick: () => void) => {
		const element = el('button', { type: 'button', class: 'button' }, [label]);
		element.addEventListener('click', onClick);
		return element;
	};

	field.prepend(
		el('div', { class: 'mun-ec-toolbar' }, [
			button(t('testAll'), () => rows.forEach((row) => void row.test())),
			button(t('expandAll'), () => rows.forEach((row) => row.setCollapsed(false))),
			button(t('collapseAll'), () => rows.forEach((row) => row.setCollapsed(true))),
		]),
	);

	let timer: ReturnType<typeof setTimeout> | undefined;
	const onEdit = (event: Event) => {
		const row = (event.target as Element).closest?.('.mun-ec-row') as HTMLElement | null;
		clearTimeout(timer);
		timer = setTimeout(() => (row && rows.get(row) ? rows.get(row)?.refresh() : refreshAll()), 150);
	};
	field.addEventListener('input', onEdit);
	field.addEventListener('change', onEdit);

	window.acf?.addAction('append', () => setTimeout(refreshAll));
	window.acf?.addAction('remove', () => setTimeout(refreshAll, 300));
	window.acf?.addAction('sortstop', () => setTimeout(refreshAll));
	window.acf?.addAction('invalid_field', (invalidField: { $el?: { get: (i: number) => HTMLElement } }) => {
		const row = invalidField.$el?.get(0)?.closest('.mun-ec-row') as HTMLElement | null;
		if (row) {
			rows.get(row)?.setCollapsed(false);
		}
	});
};

const start = () => {
	const config = window.municipioExternalContentSettings;
	const field = document.querySelector<HTMLElement>(SOURCES_FIELD);
	if (config && field) {
		init(config, field);
	}
};

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', start);
} else {
	start();
}
