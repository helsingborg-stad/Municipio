import { AppFavoritesStore } from "./favorites";

class MemoryStorage {
	private items = new Map<string, string>();
	getItem(key: string) {
		return this.items.get(key) ?? null;
	}
	setItem(key: string, value: string) {
		this.items.set(key, value);
	}
}

const favorite = (id: string) => ({ id, url: `https://example.com/${id}/`, title: id, image: null });

describe("AppFavoritesStore", () => {
	it("adds and removes favorites, newest first", () => {
		const store = new AppFavoritesStore(new MemoryStorage() as unknown as Storage, "example.com");

		expect(store.toggle(favorite("a"))).toBe(true);
		expect(store.toggle(favorite("b"))).toBe(true);
		expect(store.all().map((f) => f.id)).toEqual(["b", "a"]);

		expect(store.toggle(favorite("a"))).toBe(false);
		expect(store.has("a")).toBe(false);
		expect(store.has("b")).toBe(true);
	});

	it("keeps favorites in memory when storage is unavailable", () => {
		const throwing = {
			getItem: () => {
				throw new Error("blocked");
			},
			setItem: () => {
				throw new Error("blocked");
			},
		} as unknown as Storage;
		const store = new AppFavoritesStore(throwing, "example.com");

		store.toggle(favorite("a"));
		expect(store.has("a")).toBe(true);
	});
});
