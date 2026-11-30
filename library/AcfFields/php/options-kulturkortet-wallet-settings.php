<?php

if (function_exists('acf_add_local_field_group')) {
    acf_add_local_field_group([
        'key' => 'group_6a2301c000001',
        'title' => __('Kulturkortet Wallet', 'municipio'),
        'fields' => [
            [
                'key' => 'field_6a2301c000002',
                'label' => __('Enable Apple Wallet', 'municipio'),
                'name' => 'kulturkortet_wallet_apple_enabled',
                'type' => 'true_false',
                'default_value' => 1,
                'ui' => 1,
            ],
            [
                'key' => 'field_6a2301c00000e',
                'label' => __('Apple pass template directory', 'municipio'),
                'name' => 'kulturkortet_wallet_apple_template_directory',
                'type' => 'text',
                'instructions' => __('Folder containing the Apple pass template (pass.json and images), relative to MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY.', 'municipio'),
            ],
            [
                'key' => 'field_6a2301c000005',
                'label' => __('Apple signing certificate file name', 'municipio'),
                'name' => 'kulturkortet_wallet_apple_certificate',
                'type' => 'text',
                'instructions' => __('Path of the Pass Type ID .p12 file, relative to MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY.', 'municipio'),
            ],
            [
                'key' => 'field_6a2301c000006',
                'label' => __('Apple certificate password', 'municipio'),
                'name' => 'kulturkortet_wallet_apple_certificate_password',
                'type' => 'password',
            ],
            [
                'key' => 'field_6a2301c000009',
                'label' => __('Enable Google Wallet', 'municipio'),
                'name' => 'kulturkortet_wallet_google_enabled',
                'type' => 'true_false',
                'default_value' => 1,
                'ui' => 1,
            ],
            [
                'key' => 'field_6a2301c000010',
                'label' => __('Google Wallet issuer ID', 'municipio'),
                'name' => 'kulturkortet_wallet_google_issuer_id',
                'type' => 'text',
                'instructions' => __('The Google Wallet issuer ID, digits only.', 'municipio'),
            ],
            [
                'key' => 'field_6a2301c000011',
                'label' => __('Google service account key file', 'municipio'),
                'name' => 'kulturkortet_wallet_google_service_account_file',
                'type' => 'text',
                'instructions' => __('Path of the service account JSON key file, relative to MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY. The service account email and private key are read from the file.', 'municipio'),
            ],
            [
                'key' => 'field_6a2301c00000f',
                'label' => __('Google Wallet template directory', 'municipio'),
                'name' => 'kulturkortet_wallet_google_template_directory',
                'type' => 'text',
                'instructions' => __('Folder containing the Google Wallet generic object template (generic-object.json), relative to MUNICIPIO_WALLET_CERTIFICATE_DIRECTORY.', 'municipio'),
            ],
            [
                'key' => 'field_6a2301c00000b',
                'label' => __('Google Wallet class suffix', 'municipio'),
                'name' => 'kulturkortet_wallet_google_class_suffix',
                'type' => 'text',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'kulturkortet-wallet-settings',
                ],
            ],
        ],
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'active' => true,
        'show_in_rest' => 0,
    ]);
}
