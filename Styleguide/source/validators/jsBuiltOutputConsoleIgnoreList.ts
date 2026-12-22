export interface JsConsoleIgnoreRule {
	bundle?: string;
	method?: 'log' | 'info' | 'debug' | 'warn' | 'error';
	lineIncludes: string;
}

export const jsBuiltOutputConsoleIgnoreList: JsConsoleIgnoreRule[] = [
	// Diagnostics retained in component entries after splitting the shared bundle.
	{ bundle: 'js/components/chat.js', method: 'warn', lineIncludes: 'Failed to clear chat items from localStorage.' },
	{ bundle: 'js/components/chat.js', method: 'warn', lineIncludes: 'Failed to save chat items to localStorage.' },
	{ bundle: 'js/components/chat.js', method: 'error', lineIncludes: 'Chat component initialization failed:' },
	// DOMPurify (bundled into chat for markup sanitizing) warns about misconfiguration and Trusted Types.
	{ bundle: 'js/components/chat.js', method: 'warn', lineIncludes: 'console.warn("TrustedTypes policy "+' },
	{ bundle: 'js/components/chat.js', method: 'warn', lineIncludes: 'console.warn("DOMPurify: USE_PROFILES overrides ALLOWED_TAGS and ALLOWED_ATTR.' },
	{ bundle: 'js/components/drawer.js', method: 'error', lineIncludes: 'A drawer popover requires an id and a close button.' },
	{ bundle: 'js/components/field.js', method: 'error', lineIncludes: 'Form must have a submit button.' },
	{ bundle: 'js/components/fileinput.js', method: 'error', lineIncludes: 'Notice template not found' },
	{ bundle: 'js/components/fileinput.js', method: 'error', lineIncludes: 'Notice message element not found.' },
	{ bundle: 'js/components/fileinput.js', method: 'error', lineIncludes: 'Failed to clone template elements for file preview list.' },
	{ bundle: 'js/components/fileinput.js', method: 'error', lineIncludes: 'FilePreviewStore: Input element must have an id or name attribute' },
	{ bundle: 'js/components/fileinput.js', method: 'error', lineIncludes: 'FilePlaceholderCreator: No controller registered' },
	{ bundle: 'js/components/fileinput.js', method: 'error', lineIncludes: 'FileInput: Missing required elements in dropzone.' },
	{ bundle: 'js/components/map.js', method: 'warn', lineIncludes: 'Map element is missing required attributes:' },
	{ bundle: 'js/components/modal.js', method: 'warn', lineIncludes: 'Modal with ID' },
	{ bundle: 'js/components/slider.js', method: 'warn', lineIncludes: 'No button container found for slider:' },
	{ bundle: 'js/components/table.js', method: 'warn', lineIncludes: 'Sorting column index is not defined.' },
	{ bundle: 'js/components/table.js', method: 'error', lineIncludes: 'Table element, table body, or table head is missing.' },
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Form must have a submit button.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Error copying text to clipboard:',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Error requesting permission:',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'warn',
		lineIncludes: 'Clipboard API not supported in this browser',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'ExtendedDropdownMenu: Sibling element with class .c-nav__item-wrapper not found.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'ExtendedDropdownMenu: asyncChildContainer has no parent element.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Notice template not found',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Notice message element not found.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Failed to clone template elements for file preview list.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'FilePreviewStore: Input element must have an id or name attribute to register controller.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'FilePlaceholderCreator: No controller registered for the provided input element.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'FileInput: Missing required elements in dropzone.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'warn',
		lineIncludes: 'Modal with ID',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'warn',
		lineIncludes: 'Failed to clear chat items from localStorage. Items may persist across page reloads.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'warn',
		lineIncludes: 'Failed to save chat items to localStorage. Items will not persist across page reloads.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'error',
		lineIncludes: 'Chat component initialization failed: Missing required attributes or elements.',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'warn',
		lineIncludes: 'Map element is missing required attributes: data-js-map and data-js-map-provider',
	},
	{
		bundle: 'js/styleguide-js.js',
		method: 'warn',
		lineIncludes: 'No button container found for slider:',
	},
	{
		bundle: 'js/design-builder.js',
		method: 'error',
		lineIncludes: 'Failed to parse options attribute:',
	},
	{
		bundle: 'js/design-builder.js',
		method: 'error',
		lineIncludes: 'Failed to parse swatch select options:',
	},
];
