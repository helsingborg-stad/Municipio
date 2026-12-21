<template id="example-chat-session-ended">
    <div class="u-display--flex u-flex-wrap u-gap--1">
        @button([
            'text' => 'Start a new conversation',
            'size' => 'sm',
            'attributeList' => ['data-js-start-new' => true],
        ])
        @endbutton
        @button([
            'text' => 'Give feedback',
            'size' => 'sm',
            'style' => 'outlined',
        ])
        @endbutton
    </div>
</template>

<script>
    document.addEventListener('chat:initialized', (e) => {
        const chat = e.detail;

        if (chat.getElement().getAttribute('data-js-chat') !== 'example-chat-footer-reserve-space') {
            return;
        }

        const startConversation = () => {
            chat.enable();
            chat.addMessage('Hi! What can I help you with today?', true);
            chat.addMessage('When does the library open on Saturdays?', false);
            chat.addMessage('The city library is open 10:00–16:00 on Saturdays.', true);

            // End the session after 5 seconds and show the buttons below the messages.
            setTimeout(endConversation, 5000);
        };

        const endConversation = () => {
            chat.addInfo('The conversation has ended.');
            chat.disable();

            const actions = document.getElementById('example-chat-session-ended')
                .content.firstElementChild.cloneNode(true);

            actions.querySelector('[data-js-start-new]').addEventListener('click', () => {
                chat.removeFooterContent(actions);
                chat.hideFooter();
                chat.clearMessages();
                startConversation();
            });

            // reserveSpace: the buttons push the input down instead of covering the messages.
            chat.addFooterContent(actions, { reserveSpace: true });
            chat.showFooter();
            chat.scrollToBottom();
        };

        startConversation();
    });
</script>

@chat([
    'id' => 'example-chat-footer-reserve-space',
    'title' => 'Session ended',
    'size' => 'xs',
])
@endchat
