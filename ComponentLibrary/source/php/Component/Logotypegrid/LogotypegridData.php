<?php

declare(strict_types=1);

namespace ComponentLibrary\Component\Logotypegrid;

final class LogotypegridData
{
    public function __construct(
        public array $items = [],
        public bool $slider = false,
        public bool|int|null $autoSlide = false,
        public bool|string $peekSlides = false,
        public int $slidesPerPage = 4,
    ) {}
}
