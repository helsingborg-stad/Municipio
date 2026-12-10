export type Operator = 'EQUALS' | 'NOT_EQUALS' | 'CONTAINS' | 'NOT_CONTAINS';

export interface SourceRule {
	property_path: string;
	operator: Operator | string;
	value: string;
}

/** Unsaved settings of one source, keyed like the ACF sub fields. */
export interface SourceSettings {
	post_type: string;
	source_type: string;
	automatic_import_schedule: string;
	source_json_file_path: string;
	source_typesense_protocol: string;
	source_typesense_host: string;
	source_typesense_port: string;
	source_typesense_collection: string;
	source_typesense_api_key: string;
	rules_relation: string;
	rules: SourceRule[];
}

/** Human readable labels of select fields, as shown in the form. */
export interface SourceLabels {
	postType: string;
	sourceType: string;
	schedule: string;
}

export interface PreviewSample {
	name: string;
	id: string;
	data: Record<string, unknown>;
}

export type PreviewResponse =
	| { ok: true; total: number; matched: number; samples: PreviewSample[]; query: string }
	| { ok: false; message: string; errors?: string[] };

export interface SettingsPageConfig {
	ajaxUrl: string;
	action: string;
	nonce: string;
	i18n: Record<string, string>;
}
