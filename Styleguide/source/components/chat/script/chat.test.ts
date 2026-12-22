import Chat from './chat';

describe('Chat', () => {
	it('scrolls the message area to the bottom', () => {
		const scrollContainer = document.createElement('div');
		Object.defineProperty(scrollContainer, 'scrollHeight', { value: 500 });
		jest.spyOn(window, 'requestAnimationFrame').mockImplementation((callback) => {
			callback(0);
			return 0;
		});

		const chat = new Chat(
			document.createElement('div'),
			scrollContainer,
			{} as ChatInputInterface,
			{} as ClearInterface,
			{} as BannerInterface,
			{} as FooterInterface,
			{} as never,
			{} as TypingIndicatorInterface,
			{} as never,
		);

		chat.scrollToBottom();

		expect(scrollContainer.scrollTop).toBe(500);
	});
});
