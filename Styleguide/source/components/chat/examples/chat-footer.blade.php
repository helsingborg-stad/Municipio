<script>
    document.addEventListener('chat:initialized', (e) => {
        const chat = e.detail;

        if (chat.getElement().getAttribute('data-js-chat') !== 'example-chat-footer') {
            return;
        }

        // Show the typing indicator in the footer for 5 seconds, then post the reply.
        chat.disableSend();
        chat.showTypingIndicator('Chatbot is typing');

        setTimeout(() => {
            chat.hideTypingIndicator();
            chat.addMessage("I was typing for 5 seconds. Send me a message and I'll start typing again.", true);
            chat.enableSend();
        }, 5000);

        // Show the typing indicator while a reply to the user's message is on its way.
        chat.getElement().addEventListener('chat:message-added', (e) => {
            if (e.detail.getIsReply()) {
                return;
            }

            chat.disableSend();
            chat.showTypingIndicator('Chatbot is typing');

            setTimeout(() => {
                chat.hideTypingIndicator();
                chat.addMessage('Thanks! The dots you just saw were the typing indicator in the footer.', true);
                chat.enableSend();
            }, 2000);
        });
    });
</script>

@chat([
    'id' => 'example-chat-footer',
    'title' => 'Typing indicator',
    'size' => 'sm',
])
@endchat
