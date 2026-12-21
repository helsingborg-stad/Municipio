<?php

declare(strict_types=1);

use ComponentLibrary\Component\AppFooter\AppFooterData;
use ComponentLibrary\ComponentConfiguration\ComponentConfig;

return new ComponentConfig(
    slug: 'appFooter',
    view: 'appFooter.blade.php',
    data: AppFooterData::class,
    dependencies: ['sass' => ['components' => ['appfooter', 'nav', 'icon']]],
);
