<?php

declare(strict_types=1);

use ComponentLibrary\Component\Chat__footer\ChatFooterData;
use ComponentLibrary\ComponentConfiguration\ComponentConfig;

return new ComponentConfig(
    slug: 'chat__footer',
    view: 'chat__footer.blade.php',
    data: ChatFooterData::class,
    dependencies: ['sass' => ['components' => ['chat__footer', 'element']]],
);
