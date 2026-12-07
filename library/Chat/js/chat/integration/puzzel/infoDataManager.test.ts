import InfoDataManager from "./infoDataManager";

describe("InfoDataManager", () => {
	const setLocale = (value: unknown) => {
		Object.defineProperty(globalThis, "municipioChatLocale", { value, configurable: true, writable: true });
	};

	afterEach(() => {
		delete (globalThis as any).municipioChatLocale;
	});

	it("uses fallback strings when no locale is defined", () => {
		// Arrange
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getAgentJoinedInfoContent()).toBe("Agent has joined the chat");
		expect(manager.getAgentLeftInfoContent()).toBe("Agent has left the chat");
		expect(manager.getUserLeftInfoContent()).toBe("User has left the chat");
		expect(manager.getWaitingForAgentInfoContent()).toBe("Waiting for an agent");
		expect(manager.getMailSentInfoContent()).toBe("The conversation has been sent to your email");
		expect(manager.getMailNotSentInfoContent()).toBe("The conversation could not be sent to your email, please try again");
	});

	it("uses localized strings when available", () => {
		// Arrange
		setLocale({
			agentJoinedChat: "Anslöt",
			agentLeftChat: "Lämnade",
			userLeftChat: "Användaren lämnade chatten",
			waitingForAgent: "Väntar på en handläggare",
			mailSent: "Samtalet har skickats",
			mailNotSent: "Samtalet kunde inte skickas",
		});
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getAgentJoinedInfoContent()).toBe("Anslöt");
		expect(manager.getAgentLeftInfoContent()).toBe("Lämnade");
		expect(manager.getUserLeftInfoContent()).toBe("Användaren lämnade chatten");
		expect(manager.getWaitingForAgentInfoContent()).toBe("Väntar på en handläggare");
		expect(manager.getMailSentInfoContent()).toBe("Samtalet har skickats");
		expect(manager.getMailNotSentInfoContent()).toBe("Samtalet kunde inte skickas");
	});

	it("falls back when a localized string is not a string", () => {
		// Arrange
		setLocale({ agentJoinedChat: 42 });
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getAgentJoinedInfoContent()).toBe("Agent has joined the chat");
	});

	it.each([
		["participantJoinEvent", "agent", "Agent has joined the chat"],
		["participantLeaveEvent", "agent", "Agent has left the chat"],
		["participantLeaveEvent", "visitor", "User has left the chat"],
		["participantLeaveEvent", undefined, "Agent has left the chat"],
		["participantJoinEvent", "visitor", null],
		["typingEvent", "agent", null],
	])("returns info for %s from %s", (type, role, expected) => {
		// Arrange
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getInfoContentFromType(type, role)).toBe(expected);
	});

	it("names the agent who joined or left", () => {
		// Arrange
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getAgentJoinedInfoContent(" Dennis ")).toBe("Dennis has joined the chat");
		expect(manager.getAgentLeftInfoContent("Dennis")).toBe("Dennis has left the chat");
		expect(manager.getInfoContentFromType("participantJoinEvent", "agent", "Dennis")).toBe("Dennis has joined the chat");
		expect(manager.getInfoContentFromType("participantLeaveEvent", "agent", "Dennis")).toBe("Dennis has left the chat");
	});

	it.each([
		["no name", undefined],
		["an empty name", " "],
		["a non string name", 42],
	])("says Agent, translated, when there is %s", (_label, name) => {
		// Arrange
		setLocale({ agent: "Handläggare", agentJoinedChat: "%s har anslutit till chatten", agentLeftChat: "%s har lämnat chatten" });
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getAgentJoinedInfoContent(name)).toBe("Handläggare har anslutit till chatten");
		expect(manager.getAgentLeftInfoContent(name)).toBe("Handläggare har lämnat chatten");
	});

	it("inserts the name as it is, also when it contains replacement patterns", () => {
		// Arrange
		const manager = new InfoDataManager();

		// Act / Assert
		expect(manager.getAgentJoinedInfoContent("$& $1")).toBe("$& $1 has joined the chat");
	});
});
