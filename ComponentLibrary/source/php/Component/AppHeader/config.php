<?php

declare(strict_types=1);

use ComponentLibrary\Component\AppHeader\AppHeaderData;
use ComponentLibrary\ComponentConfiguration\ComponentConfig;

return new ComponentConfig(
    slug: 'appHeader',
    view: 'appHeader.blade.php',
    data: AppHeaderData::class,
    dependencies: ['sass' => ['components' => ['appheader', 'button', 'typography', 'icon']]],
);
