import { APP_QUERY_ARG } from "./appUrl";

/**
 * Installing the site as a web app (Settings → App → Installable on the phone). Loaded on every page while it is
 * turned on. The manifest's address is in <meta name="municipio-app-manifest"> (AppManifest::printHeadTags).
 */

/** Phones and tablets: iPadOS reports itself as a Mac with touch. */
export const isMobileDevice = (userAgent: string, platform: string, maxTouchPoints: number): boolean =>
	/Android|iPhone|iPad|iPod|Mobi/i.test(userAgent) || (platform === "MacIntel" && maxTouchPoints > 1);

/** The same page in app mode (?app=1). */
export const appModeUrl = (href: string): string => {
	const url = new URL(href);
	url.searchParams.set(APP_QUERY_ARG, "1");
	return url.toString();
};

const isInstalled = (): boolean =>
	window.matchMedia?.("(display-mode: standalone)").matches === true ||
	(window.navigator as Navigator & { standalone?: boolean }).standalone === true;

const init = (): void => {
	const manifestUrl = document.querySelector<HTMLMetaElement>('meta[name="municipio-app-manifest"]')?.content;

	// The manifest makes the site installable, on phones and tablets only: an app added on a computer (e.g. Add to
	// Dock) would open the website.
	if (!manifestUrl || !isMobileDevice(navigator.userAgent, navigator.platform, navigator.maxTouchPoints)) {
		return;
	}

	const link = document.createElement("link");
	link.rel = "manifest";
	link.href = manifestUrl;
	document.head.appendChild(link);

	// An installed app always runs in app mode. iOS opens the page the app was added from (which may even have
	// ?app=0), so an installed app outside app mode reloads the same page with ?app=1. The address is changed with
	// the History API, which only accepts the page's own origin, so the reload can never leave the site.
	if (isInstalled() && !document.body.classList.contains("is-app-mode")) {
		window.history.replaceState(window.history.state, "", appModeUrl(window.location.href));
		window.location.reload();
	}
};

if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", init);
} else {
	init();
}
