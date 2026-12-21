<?php

declare(strict_types=1);

namespace ComponentLibrary\Component\Slider;

use ComponentLibrary\ComponentConfiguration\ComponentDataReflector;
use PHPUnit\Framework\TestCase;

class SliderDataTest extends TestCase
{
    public function testNarrowOnlyIsAnOptInBoolean(): void
    {
        $reflector = new ComponentDataReflector();
        $defaults = $reflector->getDefaultArguments(SliderData::class);
        $types = $reflector->getArgumentTypes(SliderData::class);

        static::assertFalse($defaults['narrowOnly']);
        static::assertSame('boolean', $types['narrowOnly']);
    }

    public function testHideNavigationOnTouchIsAnOptInBoolean(): void
    {
        $reflector = new ComponentDataReflector();
        $defaults = $reflector->getDefaultArguments(SliderData::class);
        $types = $reflector->getArgumentTypes(SliderData::class);

        static::assertFalse($defaults['hideNavigationOnTouch']);
        static::assertSame('boolean', $types['hideNavigationOnTouch']);
    }
}
