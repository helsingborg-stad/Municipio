export interface TaxonomyFiltersInterface {
	replaceFrom(renderedHtml: ParentNode): boolean;
}

/**
 * The taxonomy filters in a posts list's filter form.
 */
export default class TaxonomyFilters implements TaxonomyFiltersInterface {
	private readonly selector = "[data-js-posts-list-taxonomy-filters]";

	public constructor(private form: HTMLFormElement | null) {}

	/**
	 * Replaces the taxonomy filters in the form with the ones from a freshly rendered posts list,
	 * so that term counts and available terms follow the filters just applied.
	 *
	 * Select components added to the DOM are initialized by the styleguide's select observer.
	 *
	 * @returns Whether the filters were replaced.
	 */
	public replaceFrom(renderedHtml: ParentNode): boolean {
		const currentFilters = this.form?.querySelector<HTMLElement>(this.selector);
		const renderedFilters = renderedHtml.querySelector<HTMLElement>(this.selector);

		if (!currentFilters || !renderedFilters) return false;

		currentFilters.replaceChildren(
			...Array.from(renderedFilters.childNodes).map((node) =>
				document.importNode(node, true),
			),
		);

		return true;
	}
}
