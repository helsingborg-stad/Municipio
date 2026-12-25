import PostsListAsync from "./PostsListAsync";
import TaxonomyFilters from "./TaxonomyFilters";
import UrlParams from "./UrlParams";
import Config from "./popover/config";
import Popover from "./popover/popover";
import Triggers from "./popover/triggers";

let form: HTMLFormElement | null = null;

/**
 * Initializes PostsListAsync for all containers with data-posts-list-async="true".
 * Should be called once on page load.
 */
export const initPostsListAsync = (): void => {
	document.addEventListener("DOMContentLoaded", () => {
		document
			.querySelectorAll<HTMLElement>('[data-posts-list-async="true"]')
			.forEach((container) => {
				const postsContainer =
					container.querySelector<HTMLElement>(".js-async-posts");
				if (postsContainer) {
					new PostsListAsync(
						container,
						postsContainer,
						getForm(container),
						new TaxonomyFilters(getForm(container)),
						new UrlParams(),
					).init();
				}
			});
	});
};

document.addEventListener('popover:initialized', (e: any) => {
	console.log(e.detail)
	if (!e.detail.element.hasAttribute('data-js-post-list-popover')) {
		return;
	}
	const config = new Config();

	const triggers = [...document.querySelectorAll<HTMLElement>('[' + config.popoverTarget + '="' + e.detail.popover.getPopoverData().id + '"]')];

	new Popover(config, e.detail.popover);
	new Triggers(config, e.detail.popover, triggers)
});

function getForm(container: HTMLElement): HTMLFormElement | null {
	form = container.querySelector<HTMLFormElement>("form");
	return form;
}