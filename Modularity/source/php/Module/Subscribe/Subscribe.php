<?php

declare(strict_types=1);

namespace Modularity\Module\Subscribe;

class Subscribe extends \Modularity\Module
{
    public $slug = 'subscribe';
    public $supports = [];
    public $blockSupports = [
        'align' => ['full'],
    ];

    public function init()
    {
        $this->nameSingular = __('Email Subscribe', 'municipio');
        $this->namePlural = __('Email Subscribtions', 'municipio');
        $this->description = __('Outputs a simple form to subscribe to a email list.', 'municipio');
    }

    public function data(): array
    {
        $data = [];

        //Set id
        $data['uid'] = uniqid($this->slug);

        //Get module data
        $fields = $this->getFields();

        $data['type'] = $fields['service'] ?? false;
        $data['content'] = $fields['content'] ?? '';
        $data['consentMessage'] = $fields['consent_message'] ?? '';

        //Translations
        $data['lang'] = (object) [
            'email' => (object) [
                'label' => __('Your email adress', 'municipio'),
                'placeholder' => __('email@email.com', 'municipio'),
                'error' => __('Please enter a valid email address', 'municipio'),
            ],
            'submit' => (object) [
                'label' => __('Subscribe', 'municipio'),
            ],
            'submitted' => (object) [
                'title' => __('Confirmation sent', 'municipio'),
                'text' =>
                    __(
                        'You have received a confirmation e-mail. To confirm the subsription please click the confirmation link in the email.',
                        'municipio',
                    )
                    . '<br>'
                    . __("Can't find the e-mail? Please check your e-mail spam folder.", 'modularity'),
            ],
            'incomplete' => (object) [
                'title' => __('Select a provider', 'municipio'),
                'text' => __(
                    'No provider for this form is selected. Please select a provider available form the list.',
                    'municipio',
                ),
            ],
            'error' => (object) [
                'title' => __('Could not subscribe', 'municipio'),
                'text' => __(
                    'Sorry, we could not subscribe you to this list at the moment. Please try again later.',
                    'municipio',
                ),
            ],
        ];

        if (empty($data['type'])) {
            return $data;
        }

        //Run service filter
        $method = 'handle' . ucfirst($data['type']) . 'Data';
        if (method_exists($this, $method)) {
            $data = $this->{$method}($data, $fields);
        }

        return $data;
    }

    private function handleUngdpData($data, $fields)
    {
        $data['formID'] = $fields['settings_for_ungapped_service']['account_id'] ?? false;
        $data['listIDs'] = $fields['settings_for_ungapped_service']['list_ids'] ?? false;
        $data['doubleOptInIssueId'] = $fields['settings_for_ungapped_service']['double_opt_in_issue_id'] ?? false;
        $data['confirmationIssueId'] = $fields['settings_for_ungapped_service']['confirmation_issue_id'] ?? false;
        $data['subscriptionConfirmedUrl'] =
            $fields['settings_for_ungapped_service']['subscription_confirmed_url'] ?? false;
        $data['subscriptionFailedUrl'] = $fields['settings_for_ungapped_service']['subscription_failed_url'] ?? false;

        return $data;
    }

    public function script()
    {
        $this->wpEnqueue?->add('js/ungapd.js');
    }

    /**
     * Available "magic" methods for modules:
     * init()            What to do on initialization
     * data()            Use to send data to view (return array)
     * style()           Enqueue style only when module is used on page
     * script            Enqueue script only when module is used on page
     * adminEnqueue()    Enqueue scripts for the module edit/add page in admin
     * template()        Return the view template (blade) the module should use when displayed
     */
}
