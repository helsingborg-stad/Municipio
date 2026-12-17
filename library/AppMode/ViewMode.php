<?php

declare(strict_types=1);

namespace Municipio\AppMode;

enum ViewMode: string
{
    case App = 'app';
    case Default = 'default';

    public function __invoke(string|self $mode): bool
    {
        return $this === (is_string($mode) ? self::tryFrom($mode) : $mode);
    }
}
