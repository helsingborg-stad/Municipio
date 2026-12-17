import PuzzelTitleHandler from "./puzzelTitleHandler";

describe("PuzzelTitleHandler", () => {
	const createHandler = () => {
		const uiManager = { setTitle: jest.fn() };
		const puzzelConfig = { getName: jest.fn().mockReturnValue("Puzzel Assistant") };
		const handler = new PuzzelTitleHandler(uiManager as any, puzzelConfig as any);

		return { handler, uiManager };
	};

	it("shows the assistant name before an agent has joined", () => {
		// Arrange
		const { handler, uiManager } = createHandler();

		// Act
		handler.showTitle();

		// Assert
		expect(uiManager.setTitle).toHaveBeenCalledWith("Puzzel Assistant");
	});

	it("shows the agent name once it is set, also when the title is shown again", () => {
		// Arrange
		const { handler, uiManager } = createHandler();

		// Act
		handler.setAgentName(" Dennis ");
		handler.showTitle();

		// Assert
		expect(uiManager.setTitle.mock.calls).toEqual([["Dennis"], ["Dennis"]]);
	});

	it.each([
		["undefined", undefined],
		["an empty name", "  "],
		["a non string", 42],
	])("keeps the current title for %s", (_label, name) => {
		// Arrange
		const { handler, uiManager } = createHandler();
		handler.setAgentName("Dennis");
		uiManager.setTitle.mockClear();

		// Act
		handler.setAgentName(name);
		handler.showTitle();

		// Assert
		expect(uiManager.setTitle).toHaveBeenCalledTimes(1);
		expect(uiManager.setTitle).toHaveBeenCalledWith("Dennis");
	});

	it("shows the assistant name again when the agent name is cleared", () => {
		// Arrange
		const { handler, uiManager } = createHandler();
		handler.setAgentName("Dennis");

		// Act
		handler.clearAgentName();

		// Assert
		expect(uiManager.setTitle).toHaveBeenLastCalledWith("Puzzel Assistant");
	});
});
