const DEFAULT_MAX_AGE_MS = 2 * 60 * 1000;

type CachedAvailability = {
	available: boolean;
	checkedAt: number;
};

/**
 * Keeps Puzzel's availability in sessionStorage for a short while, so a visitor moving between pages
 * doesn't sign in and ask Puzzel on every page view. Failed checks are not kept, so they are retried.
 * Only meant for the check on page load; starting a conversation always asks Puzzel again.
 */
class CachedPuzzelAvailability implements PuzzelAvailabilityManagerInterface {
	public constructor(
		private availabilityManager: PuzzelAvailabilityManagerInterface,
		private cacheKey: string,
		private maxAgeMs: number = DEFAULT_MAX_AGE_MS,
	) {
	}

	public async isAvailable(): Promise<boolean> {
		const cached = this.read();

		if (cached !== null) {
			return cached;
		}

		const available = await this.availabilityManager.isAvailable();
		this.write(available);

		return available;
	}

	private read(): boolean | null {
		try {
			const cached: Partial<CachedAvailability> | null = JSON.parse(window.sessionStorage.getItem(this.cacheKey) ?? "null");

			if (
				typeof cached?.available === "boolean" &&
				typeof cached.checkedAt === "number" &&
				Date.now() - cached.checkedAt < this.maxAgeMs
			) {
				return cached.available;
			}
		} catch {
			// Blocked storage or a corrupted value: ask Puzzel instead.
		}

		return null;
	}

	private write(available: boolean): void {
		try {
			const cached: CachedAvailability = { available, checkedAt: Date.now() };
			window.sessionStorage.setItem(this.cacheKey, JSON.stringify(cached));
		} catch {
			// Blocked storage: the next page view asks Puzzel again.
		}
	}
}

export default CachedPuzzelAvailability;
