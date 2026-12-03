export type AppFavorite = {
	id: string;
	url: string;
	title: string;
	image: string | null;
};

/**
 * Favorites saved in the browser. Kept per site, newest first.
 * Storage may be unavailable (private mode, blocked site data); favorites then live for the page view only.
 */
export class AppFavoritesStore {
	private memory: AppFavorite[] = [];

	constructor(
		private storage: Storage | null,
		private scope: string,
	) {}

	all(): AppFavorite[] {
		try {
			const raw = this.storage?.getItem(this.key());
			const parsed = raw ? JSON.parse(raw) : this.memory;
			return Array.isArray(parsed) ? parsed : [];
		} catch {
			return this.memory;
		}
	}

	has(id: string): boolean {
		return this.all().some((favorite) => favorite.id === id);
	}

	toggle(favorite: AppFavorite): boolean {
		const favorites = this.all();
		const exists = favorites.some((item) => item.id === favorite.id);
		const next = exists ? favorites.filter((item) => item.id !== favorite.id) : [favorite, ...favorites];

		this.save(next);
		return !exists;
	}

	private save(favorites: AppFavorite[]): void {
		this.memory = favorites;
		try {
			this.storage?.setItem(this.key(), JSON.stringify(favorites));
		} catch {
			// Storage unavailable: keep in memory only.
		}
	}

	private key(): string {
		return `municipio-app-favorites:${this.scope}`;
	}
}
