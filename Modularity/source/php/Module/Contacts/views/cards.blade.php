@if (empty($hideTitle) && !empty($postTitle))
    @typography([
        'id' => 'mod-text-' . $ID . '-label',
        'element' => 'h2',
        'variant' => 'h2',
        'classList' => ['module-title']
    ])
        {!! $postTitle !!}
    @endtypography
@endif

@element([
    'classList' => [
        'o-layout-grid',
        'o-layout-grid--cq',
        'o-layout-grid--cols-12',
        'o-layout-grid--gap-4'
    ],
    'attributeList' => !$hideTitle && !empty($postTitle) ? [
        'aria-labelledby' => 'mod-text-' . $ID . '-label'
    ] : []
])
    @foreach ($contacts as $contact)
        @element([
            'classList' => $columnsSpan
        ])
            @person([
                'givenName' => $contact['first_name'] ?? '',
                'familyName' => $contact['last_name'] ?? null,
                'jobTitle' => $contact['work_title'] ?? null,
                'administrationUnit' => $contact['administration_unit'] ?? null,
                'email' => $contact['email'] ?? null,
                'telephone' => !empty($contact['phone']) ? $contact['phone'] : [],
                'address' => $contact['address'] ?? null,
                'visitingAddress' => $contact['visiting_address'] ?? null,
                'socialMedia' => !empty($contact['social_media']) ? $contact['social_media'] : [],
                'image' => $contact['thumbnail'] ?? null,
                'description' => $contact['other'] ?? null,
                'customSections' => $contact['custom_sections'] ?? [],
                'useAvatarFallback' => isset($placeholder_avatar) ? (bool) $placeholder_avatar : true,
                'view' => $view ?? 'extended',
                'classList' => $view === 'simple' ? [
                    'u-padding--1'
                ] : []
            ])
            @endperson
        @endelement
    @endforeach
@endelement