<?php

declare(strict_types=1);

namespace ComponentLibrary\Component\Option;

use Illuminate\View\ComponentSlot;

final class OptionData
{
    public function __construct(
        public string $type = 'checkbox',
        public string $label = '',
        public bool $required = false,
        public string $value = '',
        public bool $checked = false,
        public ?string $name = null,
        public string $size = 'md',
        public bool $bordered = false,
        public bool $filled = false,
        public string|ComponentSlot $asideLabel = '',
        public string|ComponentSlot $description = '',
    ) {}
}
