export interface UrlParamsInterface {
	update(params: Record<string, unknown>, clearAll?: boolean): void;
}

/**
 * Keeps the browser URL in step with the parameters of the posts list,
 * so that a filtered or paginated list can be shared and reloaded.
 */
export default class UrlParams implements UrlParamsInterface {
	/**
	 * Replaces the query string with the given parameters and pushes it to the history.
	 * Empty values are left out, and array values are added once per item.
	 */
	public update(params: Record<string, unknown>, clearAll: boolean = false): void {
		const url = new URL(window.location.href);

		if (clearAll) {
			url.search = "";
		}

		this.removeParamsNotIn(url, params);

		Object.entries(params).forEach(([key, value]) => {
			if (Array.isArray(value)) {
				this.setArrayParam(url, key, value);
			} else if (this.hasValue(value)) {
				url.searchParams.set(key, String(value));
			} else {
				url.searchParams.delete(key);
			}
		});

		history.pushState({ postsListAsync: true }, "", url.toString());
		window.dispatchEvent(new Event("pushstate"));
	}

	private removeParamsNotIn(url: URL, params: Record<string, unknown>): void {
		const keys = Object.keys(params);

		// Collected first: deleting while iterating searchParams skips entries.
		[...url.searchParams.keys()]
			.filter((key) => !keys.includes(key))
			.forEach((key) => url.searchParams.delete(key));
	}

	/**
	 * Multiselect values. The key is expected to carry the [] suffix already.
	 */
	private setArrayParam(url: URL, key: string, values: unknown[]): void {
		// Clean up both with and without the [] suffix.
		url.searchParams.delete(key.replace(/\[\]$/, ""));
		url.searchParams.delete(key);

		values
			.filter((value) => this.hasValue(value))
			.forEach((value) => url.searchParams.append(key, String(value)));
	}

	private hasValue(value: unknown): boolean {
		return value !== null && value !== undefined && value !== "";
	}
}
