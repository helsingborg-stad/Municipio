import { isInApp, type AppPages } from "./appPages";
import { isPreview, websiteUrl, withoutAppArg } from "./appUrl";

type AppConfig = { pages?: AppPages | null; userAgentToken?: string };

const getConfig = (): AppConfig => {
	try {
		return JSON.parse(document.querySelector<HTMLElement>("[data-js-app-config]")?.dataset.jsAppConfig ?? "{}");
	} catch {
		return {};
	}
};

const isInstalled = (): boolean =>
	window.matchMedia?.("(display-mode: standalone)").matches === true ||
	(window.navigator as Navigator & { standalone?: boolean }).standalone === true;

/**
 * Set aria-pressed from our own state. The styleguide's AriaPressedToggler also flips aria-pressed
 * on click, so the value is set again after all click listeners have run.
 */
const setPressed = (element: HTMLElement, pressed: boolean): void => {
	element.setAttribute("aria-pressed", String(pressed));
	window.setTimeout(() => element.setAttribute("aria-pressed", String(pressed)), 0);
};

/**
 * Back button: go back in history when we came from this site, otherwise follow the link.
 */
const initBackButton = (): void => {
	document.querySelectorAll<HTMLAnchorElement>(".c-appheader__back").forEach((link) => {
		link.addEventListener("click", (event) => {
			const cameFromThisSite = document.referrer !== "" && new URL(document.referrer).host === document.location.host;

			if (cameFromThisSite && window.history.length > 1) {
				event.preventDefault();
				window.history.back();
			}
		});
	});
};

/**
 * Filter button on archives: show or hide the archive filters.
 */
const initFiltersToggle = (): void => {
	const toggle = document.querySelector<HTMLButtonElement>("[data-js-app-filters-toggle]");
	const hasFilters = document.querySelector(".s-archive-filter") !== null;

	if (!toggle) {
		return;
	}

	if (!hasFilters) {
		toggle.hidden = true;
		return;
	}

	// Keep filters open after filtering, so the visitor sees what is applied.
	// Pagination and the posts list's cache key are not filters.
	const params = new URLSearchParams(window.location.search);
	const isFiltered = [...params.keys()].some((key) => !["app", "posts_list_cache_key"].includes(key) && !key.endsWith("_page"));
	let isOpen = false;
	const setOpen = (open: boolean) => {
		isOpen = open;
		setPressed(toggle, open);
		document.body.classList.toggle("app-filters-open", open);
	};

	toggle.addEventListener("click", () => setOpen(!isOpen));
	setOpen(isFiltered);
};

/**
 * Share button: uses the device share sheet when available, otherwise stays hidden.
 */
const initShareButtons = (): void => {
	if (typeof navigator.share !== "function") {
		return;
	}

	document.querySelectorAll<HTMLButtonElement>("[data-js-app-share]").forEach((button) => {
		let share: { title?: string; url?: string } = {};
		try {
			share = JSON.parse(button.dataset.jsAppShare ?? "{}");
		} catch {
			// Fall back to the current page.
		}

		button.hidden = false;
		button.addEventListener("click", () => {
			navigator
				.share({ title: share.title ?? document.title, url: share.url ?? withoutAppArg(window.location.href) })
				.catch(() => {
					// Cancelled by the user or not allowed: nothing to do.
				});
		});
	});
};

/**
 * Links to pages that are not part of the app open in the phone's browser (target _blank, which
 * the app's WebView hands over to the system browser). Links to other sites always do.
 */
const initExternalLinks = (config: AppConfig): void => {
	document.addEventListener("click", (event) => {
		const link = (event.target as Element | null)?.closest?.("a[href]") as HTMLAnchorElement | null;

		if (!link || link.target === "_blank" || link.hasAttribute("download") || !/^https?:$/.test(link.protocol)) {
			return;
		}

		const url = new URL(link.href);
		if (!isInApp(url, window.location, config.pages ?? null)) {
			link.target = "_blank";
			link.rel = "noopener";
		} else if (url.searchParams.get("app") !== "0" && !link.getAttribute("href")?.startsWith("#")) {
			url.searchParams.set("app", "1");
			link.href = url.toString();
		}
	});
};

/** Preserve app mode in forms targeting the app. GET submissions replace the action query string. */
export const initForms = (config: AppConfig): void => {
    document.addEventListener("submit", (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        form.querySelector('input[data-app-mode-field]')?.remove();
        const submitter = (event as SubmitEvent).submitter;
        const button = submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement ? submitter : null;
        const action = new URL(button?.getAttribute("formaction") ?? form.action, window.location.href);
        if (!isInApp(action, window.location, config.pages ?? null)) return;
        const method = (button?.getAttribute("formmethod") ?? form.method).toLowerCase();
        if (method === "get") {
            let input = form.querySelector<HTMLInputElement>('input[data-app-mode-field]');
            if (!input) {
                input = document.createElement("input");
                input.type = "hidden";
                input.name = "app";
                input.dataset.appModeField = "";
                form.appendChild(input);
            }
            input.value = "1";
        } else if (method === "post") {
            action.searchParams.set("app", "1");
            if (button?.hasAttribute("formaction")) button.setAttribute("formaction", action.toString());
            else form.action = action.toString();
        }
    });
};

/**
 * Preview in a regular browser (?app=1): show a bar with a link back to the website.
 * Never shown in the app or in an installed web app.
 */
const initPreviewBar = (config: AppConfig): void => {
	const bar = document.querySelector<HTMLElement>("[data-js-app-preview]");
	const link = bar?.querySelector<HTMLAnchorElement>("a");

	if (!bar || !link || !isPreview(window.navigator.userAgent, config.userAgentToken ?? "", isInstalled())) {
		return;
	}

	link.href = websiteUrl(window.location.href);
	bar.hidden = false;
};

const init = (): void => {
	const config = getConfig();

	initForms(config);
	initPreviewBar(config);
	initExternalLinks(config);
	initShareButtons();
	initFiltersToggle();
	initBackButton();
};

// The script may run after DOMContentLoaded (deferred or injected), so init right away when ready.
if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", init);
} else {
	init();
}
