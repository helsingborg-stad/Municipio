import { SourceLabels, SourceRule, SourceSettings } from './types';

export type Translate = (key: string, ...args: Array<string | number>) => string;

/**
 * Create a translate function from a map of strings with %s / %d placeholders.
 */
export const createTranslate =
	(strings: Record<string, string>): Translate =>
	(key, ...args) => {
		let index = 0;
		return (strings[key] ?? key).replace(/%[sd]/g, () => String(args[index++] ?? ''));
	};

const OPERATOR_SYMBOLS: Record<string, string> = {
	EQUALS: '=',
	NOT_EQUALS: '≠',
	CONTAINS: '∋',
	NOT_CONTAINS: '∌',
};

/**
 * The symbol used for an operator in a rule chip.
 */
export const operatorSymbol = (operator: string): string => OPERATOR_SYMBOLS[operator] ?? '=';

/**
 * A short text for a rule, e.g. `name ∋ "concert"`.
 */
export const describeRule = (rule: SourceRule): string =>
	`${rule.property_path || '?'} ${operatorSymbol(rule.operator)} "${rule.value}"`;

/**
 * Where the source reads from, e.g. `example.com › Event` or a file path.
 */
export const describeLocation = (settings: SourceSettings): string => {
	if (settings.source_type === 'json') {
		return settings.source_json_file_path;
	}

	if (settings.source_type === 'typesense') {
		return [settings.source_typesense_host, settings.source_typesense_collection].filter(Boolean).join(' › ');
	}

	return '';
};

/**
 * The parts of the one-line summary shown in a row header.
 */
export const describeSource = (settings: SourceSettings, labels: SourceLabels, t: Translate): string[] => {
	const count = settings.rules.length;
	const rules =
		count === 0
			? t('noRules')
			: t(count === 1 ? 'oneRule' : 'manyRules', count) +
				(count > 1 ? ` (${t(settings.rules_relation === 'AND' ? 'relationAll' : 'relationAny')})` : '');

	return [labels.sourceType, describeLocation(settings), labels.schedule, rules].filter((part) => part !== '');
};

/**
 * Format a number for display in the admin's language, e.g. "1 637" in Swedish.
 */
export const formatNumber = (value: number, locale: string | undefined = document.documentElement.lang || undefined): string => {
	try {
		return value.toLocaleString(locale);
	} catch {
		return value.toLocaleString();
	}
};

/**
 * A stable fingerprint of the settings, used to tell if a test result is out of date.
 */
export const fingerprint = (settings: SourceSettings): string => JSON.stringify(settings);
