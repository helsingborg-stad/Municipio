import { postsListRender } from "../restApi/endpoints/postsListRender";
import type { TaxonomyFiltersInterface } from "./TaxonomyFilters";
import type { UrlParamsInterface } from "./UrlParams";

type Params = Record<string, unknown>;

/**
 * Filters and paginates a posts list without reloading the page:
 * the list is rendered again through the REST API and swapped in place.
 */
export default class PostsListAsync {
	private readonly attributes: Params;
	private requestCount: number = 0;

	public constructor(
		private container: HTMLElement,
		private postsContainer: HTMLElement,
		private form: HTMLFormElement | null,
		private taxonomyFilters: TaxonomyFiltersInterface,
		private urlParams: UrlParamsInterface,
	) {
		this.attributes = JSON.parse(this.container.dataset?.postsListAttributes || "{}");
	}

	public init(): void {
		this.setupAccessibility();
		this.container.addEventListener("click", this.handlePaginationClick);
		this.container.addEventListener("click", this.handleResetClick);
		this.form?.addEventListener("submit", this.handleFormSubmit);
	}

	private setupAccessibility(): void {
		this.container.setAttribute("aria-live", "polite");
		this.container.setAttribute("aria-atomic", "true");
	}

	private handlePaginationClick = (e: MouseEvent): void => {
		const link = (e.target as HTMLElement).closest(".c-pagination a[href]");

		if (!link) return;

		e.preventDefault();
		const url = new URL(link.getAttribute("href") || "", window.location.origin);
		this.render(Object.fromEntries(url.searchParams.entries()), false);
	};

	private handleFormSubmit = (e: SubmitEvent): void => {
		if (!this.form) return;

		e.preventDefault();
		const params = this.getFormParams(this.form);

		// Filtering starts over from the first page.
		new URL(window.location.href).searchParams.forEach((value, key) => {
			if (key.endsWith("_page") && !isNaN(Number(value))) {
				params[key] = "";
			}
		});

		this.render(params);
	};

	/**
	 * The reset button is a link inside the filter form.
	 */
	private handleResetClick = (e: MouseEvent): void => {
		const resetLink = (e.target as HTMLElement).closest('a[href]:not([href*="page"])');

		if (!resetLink || !this.form || !this.form.contains(resetLink)) return;

		e.preventDefault();
		this.clearSelects(this.form);
		this.form.reset();
		this.render({}, true);
	};

	/**
	 * Multiselect inputs give several values for one key: those are collected
	 * under the key with array notation, so that PHP reads them as an array.
	 */
	private getFormParams(form: HTMLFormElement): Params {
		const formData = new FormData(form);
		const params: Params = {};

		new Set(formData.keys()).forEach((key) => {
			const values = formData.getAll(key);

			if (values.length > 1) {
				params[key.endsWith("[]") ? key : `${key}[]`] = values;
			} else {
				params[key] = values[0];
			}
		});

		return params;
	}

	/**
	 * form.reset() does not reach the styleguide's select components, so they are cleared one by one.
	 */
	private clearSelects(form: HTMLFormElement): void {
		form.querySelectorAll<HTMLElement>("[data-js-select-component]").forEach((component) => {
			const selectEl = component.querySelector<HTMLSelectElement>("[data-js-select-element]");

			if (!selectEl) return;

			if (selectEl.hasAttribute("multiple")) {
				Array.from(selectEl.options).forEach((option) => {
					option.selected = false;
					option.removeAttribute("selected");
				});
				selectEl.dispatchEvent(new Event("change"));
			} else {
				component.querySelector<HTMLButtonElement>("[data-js-select-clear]")?.click();
			}
		});
	}

	private async render(params: Params, clearUrlParams: boolean = false): Promise<void> {
		const paramsWithCacheKey = this.addFilterCacheKey(params);
		this.urlParams.update(paramsWithCacheKey, clearUrlParams);
		const currentRequest = ++this.requestCount;

		try {
			this.setIsLoading(true);
			const html = await this.fetchHTML(paramsWithCacheKey);
			const staleResponse = currentRequest !== this.requestCount;
			if (staleResponse) return;
			this.renderHTML(html);
			this.scrollIntoViewIfNeeded();
		} catch (err) {
			console.error(err);
		} finally {
			this.setIsLoading(false);
		}
	}

	/**
	 * Adds a key made from the archive filters, so that each combination of filters is cached on its own.
	 */
	private addFilterCacheKey(params: Params): Params {
		const filterEntries = Object.entries(params)
			.filter(([key, value]) => key.startsWith("archive_") && value !== "")
			.flatMap(([key, value]) => {
				const values = Array.isArray(value) ? [...value].sort() : [value];
				return values.map((item) => `${key}=${String(item)}`);
			})
			.sort();

		if (filterEntries.length === 0) return params;

		const cacheKey = filterEntries
			.join("&")
			.split("")
			.reduce((hash, value) => ((hash << 5) - hash + value.charCodeAt(0)) | 0, 0)
			.toString(36);

		return { ...params, posts_list_cache_key: cacheKey };
	}

	private fetchHTML(params: Params): Promise<string> {
		return postsListRender.call({
			attributes: JSON.stringify(this.attributes) as unknown as Params,
			...params,
		});
	}

	private renderHTML(html: string): void {
		const temp = document.createElement("div");
		temp.innerHTML = html;

		const selector = [...this.postsContainer.classList]
			.map((className) => `.${className}`)
			.join("");
		const newContent = temp.querySelector<HTMLElement>(selector);

		if (newContent) this.postsContainer.innerHTML = newContent.innerHTML;
		this.taxonomyFilters.replaceFrom(temp);
	}

	private setIsLoading(isLoading: boolean): void {
		const toggle = (element: Element, className: string) =>
			element.classList.toggle(className, isLoading);

		this.container.setAttribute("aria-busy", isLoading ? "true" : "false");
		this.container.querySelectorAll("[data-js-posts-list-item]").forEach((item) => {
			toggle(item, "u-preloader--inner");
			toggle(item, "u-preloader--exclude");
		});

		toggle(this.container, "is-loading");
	}

	private scrollIntoViewIfNeeded(): void {
		const rect = this.postsContainer.getBoundingClientRect();
		const isTopInView = rect.top >= 0 && rect.top <= window.innerHeight;

		if (!isTopInView) {
			this.postsContainer.scrollIntoView({ behavior: "smooth", block: "start" });
		}
	}
}
