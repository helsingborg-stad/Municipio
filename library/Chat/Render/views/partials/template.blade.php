@element([
    'componentElement' => 'template',
    'attributeList' => [
        'data-js-municipio-chat-template' => 'true'
    ]
])
<!-- Chat template -->
    @button([
        'icon' => 'edit_square',
        'size' => 'md',
        'style' => 'basic',
        'color' => 'default',
        'reversePositions' => true,
        'attributeList' => [
            'data-js-chat-clear' => true,
            'aria-label' => $lang['clear'],
            'data-tooltip' => $lang['clear']
        ],
    ])
    @endbutton
    @button([
        'icon' => 'minimize',
        'size' => 'md',
        'style' => 'basic',
        'color' => 'default',
        'reversePositions' => true,
        'classList' => [
            'u-margin__left--0'
        ],
        'attributeList' => [
            'data-js-chat-minimize' => true,
            'popovertarget' => 'chat-global-root',
            'popovertargetaction' => 'hide',
            'aria-label' => $lang['minimize'],
            'data-tooltip' => $lang['minimize']
        ],
    ])
    @endbutton
    @button([
        'icon' => 'close',
        'size' => 'md',
        'style' => 'basic',
        'color' => 'default',
        'reversePositions' => true,
        'classList' => [
            'u-margin__left--0'
        ],
        'attributeList' => [
            'data-js-chat-close' => true,
            'popovertarget' => 'chat-global-root',
            'popovertargetaction' => 'hide',
            'aria-label' => $lang['close'],
            'data-tooltip' => $lang['close']
        ],
    ])
    @endbutton
    @element([
        'classList' => [
            'u-position--absolute',
            'u-level--1',
            'u-height--100',
            'u-width--100',
            'u-display--flex',
            'u-align-items--center',
            'u-justify-content--center'
        ],
        'attributeList' => [
            'data-js-chat-close-confirmation' => true,
            'style' => 'background-color: var(--color--surface-alt, #fff)'
        ]
    ])
        @button([
            'icon' => 'arrow_back',
            'text' => $lang['cancel'],
            'color' => 'primary',
            'style' => 'outlined',
            'reversePositions' => true,
            'attributeList' => [
                'data-js-chat-close-cancel' => true
            ]
        ])
        @endbutton
        @button([
            'icon' => 'check',
            'text' => $lang['endChat'],
            'color' => 'primary',
            'reversePositions' => true,
            'attributeList' => [
                'data-js-chat-close-confirm' => true
            ]
        ])
        @endbutton
    @endelement
    @avatar([
        'classList' => ['o-layout-grid--align-center'],
        'attributeList' => [
            'data-js-chat-avatar' => 0
        ],
        'size' => 'sm',
        'icon' => [
            'name' => 'person',
            'size' => 'md'
        ]
    ])
    @endavatar
    @avatar([
        'classList' => ['o-layout-grid--align-center'],
        'attributeList' => [
            'data-js-chat-avatar' => 1
        ],
        'size' => 'sm',
        'image' => '#'
    ])
    @endavatar
    @button([
        'attributeList' => [
            'data-js-new-chat' => true
        ],
        'icon' => 'edit_square',
        'text' => $lang['newChat'],
        'classList' => [
            'u-margin__top--1'
        ]
    ])
    @endbutton
    @button([
        'attributeList' => [
            'data-js-clear-chat' => true
        ],
        'icon' => 'delete',
        'text' => $lang['clearChat'],
        'classList' => [
            'u-margin__top--1'
        ]
    ])
    @endbutton

    {{-- Shown in the chat footer once a chat has ended. The footer takes a single element, so the buttons are wrapped. --}}
    @element([
        'classList' => [
            'u-display--flex'
        ],
        'attributeList' => [
            'data-js-chat-ended-actions' => true,
            'style' => 'gap: var(--base, 8px)'
        ]
    ])
        @button([
            'attributeList' => [
                'data-js-get-pdf' => true
            ],
            'icon' => 'picture_as_pdf',
            'text' => $lang['getPdf']
        ])
        @endbutton
        @button([
            'attributeList' => [
                'data-js-mail-me' => true
            ],
            'icon' => 'mail',
            'text' => $lang['mailMe']
        ])
        @endbutton
    @endelement

    @form([
        'validation' => false,
        'classList' => [
            'u-display--flex',
            'u-flex-direction--column'
        ],
        'attributeList' => [
            'data-js-mail-form' => true,
            'style' => 'gap: var(--base, 8px)',
        ]
    ])
        @field([
            'type' => 'email',
            'name' => 'email',
            'label' => $lang['email'],
            'placeholder' => $lang['emailPlaceholder'],
            'required' => true,
            'fieldAttributeList' => [
                'autocomplete' => 'email'
            ]
        ])
        @endfield
        @element([
            'classList' => [
                'u-display--flex',
                'u-justify-content--end'
            ],
            'attributeList' => [
                'style' => 'gap: var(--base, 8px)'
            ]
        ])
            @button([
                'type' => 'button',
                'icon' => 'arrow_back',
                'text' => $lang['cancel'],
                'style' => 'outlined',
                'color' => 'primary',
                'reversePositions' => true,
                'attributeList' => [
                    'data-js-mail-cancel' => true
                ]
            ])
            @endbutton
            @button([
                'type' => 'submit',
                'icon' => 'send',
                'text' => $lang['send'],
                'color' => 'primary'
            ])
            @endbutton
        @endelement
    @endelement
@endelement