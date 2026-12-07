<?php

namespace Municipio\Chat\Render;

use Municipio\Chat\Config\ChatConfigInterface;
use Municipio\HooksRegistrar\Hookable;
use WpService\Contracts\__;
use WpService\Contracts\AddAction;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class ChatEnqueue implements Hookable
{
    public function __construct(
        private __&AddAction $wpService,
        private EnqueueManagerInterface $enqueue,
        private ChatConfigInterface $config,
    ) {}

    public function addHooks(): void
    {
        $this->wpService->addAction('wp_enqueue_scripts', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        $this->enqueue
            ->add('js/chat.js')
            ->with()
            ->translation('municipioChatLocale', [
                'errorMessage' => $this->wpService->__(
                    'Something went wrong, please try again later',
                    'municipio',
                ),
                'chatClosed' => $this->wpService->__(
                    'The chat is closed right now, please try again later',
                    'municipio',
                ),
                'messageNotSent' => $this->wpService->__(
                    'The message could not be sent',
                    'municipio',
                ),
                'queuePosition' => $this->wpService->__(
                    'Queue position',
                    'municipio',
                ),
                'agentLeftChatInactive' => $this->wpService->__(
                    'The agent has left and the chat is now inactive',
                    'municipio',
                ),
                'userLeftChatInactive' => $this->wpService->__(
                    'You have left and the chat is now inactive',
                    'municipio',
                ),
                'waitingForAgent' => $this->wpService->__(
                    'Waiting for an agent',
                    'municipio',
                ),
                'agent' => $this->wpService->__(
                    'Agent',
                    'municipio',
                ),
                'agentJoinedChat' => $this->wpService->__(
                    /* translators: %s: the agent's name, or "Agent" when it is unknown */
                    '%s has joined the chat',
                    'municipio',
                ),
                'userLeftChat' => $this->wpService->__(
                    'You have left the chat',
                    'municipio',
                ),
                'agentLeftChat' => $this->wpService->__(
                    /* translators: %s: the agent's name, or "Agent" when it is unknown */
                    '%s has left the chat',
                    'municipio',
                ),
                'mailSent' => $this->wpService->__(
                    'The conversation has been sent to your email',
                    'municipio',
                ),
                'mailNotSent' => $this->wpService->__(
                    'The conversation could not be sent to your email, please try again',
                    'municipio',
                ),
            ]);

        $this->enqueue->add('css/chat.css');
    }
}
