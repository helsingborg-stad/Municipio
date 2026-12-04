import { AppFavoritesStore, type AppFavorite } from "./favorites";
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

const getStorage = (): Storage | null => {
	try {
		return window.localStorage;
	} catch {
		return null;
	}
};

const store = new AppFavoritesStore(getStorage(), document.location.host);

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
 * Heart on a single post: save or remove the post as a favorite.
 */
const initFavoriteButtons = (): void => {
	document.querySelectorAll<HTMLButtonElement>("[data-js-app-favorite]").forEach((button) => {
		const favorite = parseFavorite(button.dataset.jsAppFavorite);

		if (!favorite) {
			return;
		}

		const render = () => setPressed(button, store.has(favorite.id));

		button.addEventListener("click", () => {
			store.toggle(favorite);
			render();
		});

		render();
	});
};

/**
 * Heart on an archive: show or hide the list of saved favorites. The rows are made from the
 * server rendered templates (@collection__item, @notice).
 */
const initFavoritesList = (): void => {
	const toggle = document.querySelector<HTMLButtonElement>("[data-js-app-favorites-toggle]");
	const panel = document.querySelector<HTMLElement>("[data-js-app-favorites]");
	const list = panel?.querySelector<HTMLElement>("[data-js-app-favorites-list]");
	const itemTemplate = panel?.querySelector<HTMLTemplateElement>("[data-js-app-favorite-template]");
	const emptyTemplate = panel?.querySelector<HTMLTemplateElement>("[data-js-app-favorites-empty-template]");
	const main = document.getElementById("main-content");

	if (!toggle || !panel || !list || !itemTemplate || !emptyTemplate) {
		return;
	}

	let isOpen = false;
	const setOpen = (open: boolean) => {
		isOpen = open;
		setPressed(toggle, open);
		panel.hidden = !open;
		if (main) {
			main.hidden = open;
		}
		if (open) {
			renderFavorites(list, itemTemplate, emptyTemplate);
		}
	};

	toggle.addEventListener("click", () => setOpen(!isOpen));
};

const renderFavorites = (list: HTMLElement, itemTemplate: HTMLTemplateElement, emptyTemplate: HTMLTemplateElement): void => {
	const favorites = store.all();

	if (favorites.length === 0) {
		list.replaceChildren(emptyTemplate.content.cloneNode(true));
		return;
	}

	list.replaceChildren(
		...favorites.map((favorite) => {
			const item = itemTemplate.content.cloneNode(true) as DocumentFragment;
			const link = item.querySelector<HTMLAnchorElement>("a");
			const image = item.querySelector<HTMLImageElement>("img");
			const title = item.querySelector<HTMLElement>("h2");

			if (link) {
				link.href = favorite.url;
			}
			if (image && favorite.image) {
				image.src = favorite.image;
			} else {
				image?.closest("[class*='__before']")?.remove();
			}
			if (title) {
				title.textContent = favorite.title;
			}

			return item;
		}),
	);
};

const parseFavorite = (value?: string): AppFavorite | null => {
	try {
		const parsed = JSON.parse(value ?? "");
		return typeof parsed?.id === "string" && typeof parsed?.url === "string" ? parsed : null;
	} catch {
		return null;
	}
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

		if (!isInApp(new URL(link.href), window.location, config.pages ?? null)) {
			link.target = "_blank";
			link.rel = "noopener";
		}
	});
};

/**
 * ?app=1 is removed from the address once app mode is on (it follows in a session cookie), so it is
 * not passed on when someone copies the address and sends it to someone else.
 */
const removeAppArgFromAddress = (): void => {
	const clean = withoutAppArg(window.location.href);

	if (clean !== window.location.href) {
		window.history.replaceState(window.history.state, "", clean);
	}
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

	removeAppArgFromAddress();
	initPreviewBar(config);
	initExternalLinks(config);
	initShareButtons();
	initFiltersToggle();
	initBackButton();
	initFavoriteButtons();
	initFavoritesList();
};

// The script may run after DOMContentLoaded (deferred or injected), so init right away when ready.
if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", init);
} else {
	init();
}
