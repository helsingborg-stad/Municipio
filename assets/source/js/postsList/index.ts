import PostsListAsync from "./PostsListAsync";
import TaxonomyFilters from "./TaxonomyFilters";
import UrlParams from "./UrlParams";
import Popover from "./popover";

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
				const form = container.querySelector<HTMLFormElement>("form");
				if (postsContainer) {
					new PostsListAsync(
						container,
						postsContainer,
						form,
						new TaxonomyFilters(form),
						new UrlParams(),
					).init();
				}
			});
	});
};
