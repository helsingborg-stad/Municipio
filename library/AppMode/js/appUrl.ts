/** The query argument that turns app mode on (1) or off (0). */
export const APP_QUERY_ARG = "app";

/**
 * The address without ?app=1 / ?app=0, so it is not passed on when copied or shared:
 * This is used for sharing a website URL.
 */
export const withoutAppArg = (href: string): string => {
	const url = new URL(href);
	url.searchParams.delete(APP_QUERY_ARG);
	return url.toString();
};
