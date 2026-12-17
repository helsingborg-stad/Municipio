/** Paths that are part of the app: exact pages, and pages including everything below them. */
export type AppPages = {
	exact: string[];
	prefix: string[];
};

/** The path with exactly one trailing slash. */
const normalize = (path: string): string => {
	let end = path.length;
	while (end > 0 && path[end - 1] === "/") {
		end--;
	}
	return path.slice(0, end) + "/";
};

/**
 * Whether a link stays in the app. Links to other sites never do. With no page list (all pages are
 * part of the app) every link on the site does.
 */
export const isInApp = (url: URL, current: { host: string }, pages: AppPages | null): boolean => {
	if (url.host !== current.host) {
		return false;
	}

	if (!pages) {
		return true;
	}

	const path = normalize(url.pathname);

	return pages.exact.some((page) => normalize(page) === path) || pages.prefix.some((page) => path.startsWith(normalize(page)));
};
