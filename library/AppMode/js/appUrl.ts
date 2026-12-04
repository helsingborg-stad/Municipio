/** The query argument that turns app mode on (1) or off (0). */
export const APP_QUERY_ARG = "app";

/**
 * The address without ?app=1 / ?app=0, so it is not passed on when copied or shared:
 * app mode follows in a session cookie once it is on.
 */
export const withoutAppArg = (href: string): string => {
	const url = new URL(href);
	url.searchParams.delete(APP_QUERY_ARG);
	return url.toString();
};

/** The same page on the website (?app=0 turns app mode off). */
export const websiteUrl = (href: string): string => {
	const url = new URL(href);
	url.searchParams.set(APP_QUERY_ARG, "0");
	return url.toString();
};

/**
 * Whether app mode is a preview in a regular browser: not the app (its user agent has the token)
 * and not installed on the home screen.
 */
export const isPreview = (userAgent: string, token: string, isInstalled: boolean): boolean =>
	!isInstalled && (token === "" || !userAgent.toLowerCase().includes(token.toLowerCase()));
