<?php

namespace Municipio\Customizer\Sections\Header;

use Municipio\Customizer\CustomizerField;

class LoginLogout
{
    public function __construct(string $sectionID)
    {
        CustomizerField::addField([
            'type' => 'checkbox',
            'settings' => 'header_login_logout_show_in_mobile_menu',
            'label' => esc_html__('Show in mobile menu', 'municipio'),
            'section' => $sectionID,
            'default' => false,
            'priority' => 10,
            'output' => [
                [
                    'type' => 'controller',
                ],
            ],
        ]);
    }
}
