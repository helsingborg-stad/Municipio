import CachedPuzzelAvailability from "./cachedPuzzelAvailability";

describe("CachedPuzzelAvailability", () => {
	const cacheKey = "municipio:chat:puzzel:availability:customer:queue";

	const createCache = (isAvailable = jest.fn().mockResolvedValue(true), maxAgeMs = 60_000) => ({
		isAvailable,
		cache: new CachedPuzzelAvailability({ isAvailable }, cacheKey, maxAgeMs),
	});

	afterEach(() => {
		window.sessionStorage.clear();
		jest.restoreAllMocks();
	});

	it.each([true, false])("asks Puzzel once and reuses the answer (%p) within the max age", async (available) => {
		// Arrange
		const { cache, isAvailable } = createCache(jest.fn().mockResolvedValue(available));

		// Act
		const first = await cache.isAvailable();
		const second = await cache.isAvailable();

		// Assert
		expect(first).toBe(available);
		expect(second).toBe(available);
		expect(isAvailable).toHaveBeenCalledTimes(1);
	});

	it("shares the answer between instances, e.g. across page views", async () => {
		// Arrange
		const first = createCache(jest.fn().mockResolvedValue(true));
		const second = createCache(jest.fn().mockResolvedValue(false));

		// Act
		await first.cache.isAvailable();
		const result = await second.cache.isAvailable();

		// Assert
		expect(result).toBe(true);
		expect(second.isAvailable).not.toHaveBeenCalled();
	});

	it("asks Puzzel again once the answer is older than the max age", async () => {
		// Arrange
		const now = jest.spyOn(Date, "now").mockReturnValue(1_000_000);
		const { cache, isAvailable } = createCache(jest.fn().mockResolvedValueOnce(true).mockResolvedValueOnce(false));
		await cache.isAvailable();
		now.mockReturnValue(1_000_000 + 60_000);

		// Act
		const result = await cache.isAvailable();

		// Assert
		expect(result).toBe(false);
		expect(isAvailable).toHaveBeenCalledTimes(2);
	});

	it("does not keep a failed check, so it is retried", async () => {
		// Arrange
		const { cache, isAvailable } = createCache(jest.fn().mockRejectedValueOnce(new Error("Network error")).mockResolvedValueOnce(true));

		// Act / Assert
		await expect(cache.isAvailable()).rejects.toThrow("Network error");
		await expect(cache.isAvailable()).resolves.toBe(true);
		expect(isAvailable).toHaveBeenCalledTimes(2);
	});

	it.each([
		["corrupted JSON", "{"],
		["a value of the wrong shape", JSON.stringify({ available: "yes", checkedAt: Date.now() })],
	])("ignores %s in storage", async (_label, stored) => {
		// Arrange
		window.sessionStorage.setItem(cacheKey, stored);
		const { cache, isAvailable } = createCache(jest.fn().mockResolvedValue(false));

		// Act
		const result = await cache.isAvailable();

		// Assert
		expect(result).toBe(false);
		expect(isAvailable).toHaveBeenCalledTimes(1);
	});

	it("still answers when sessionStorage is blocked", async () => {
		// Arrange
		jest.spyOn(Storage.prototype, "getItem").mockImplementation(() => { throw new Error("Blocked"); });
		jest.spyOn(Storage.prototype, "setItem").mockImplementation(() => { throw new Error("Blocked"); });
		const { cache } = createCache(jest.fn().mockResolvedValue(true));

		// Act / Assert
		await expect(cache.isAvailable()).resolves.toBe(true);
	});
});
