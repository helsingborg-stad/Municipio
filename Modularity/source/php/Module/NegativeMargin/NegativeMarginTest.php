<?php

declare(strict_types=1);

namespace Modularity\Module\NegativeMargin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NegativeMarginTest extends TestCase
{
    #[DataProvider('amountProvider')]
    public function testWrapperClassUsesAClampedAmount(mixed $amount, string $expectedClass): void
    {
        $module = (new \ReflectionClass(NegativeMargin::class))->newInstanceWithoutConstructor();
        $module->data = ['amount' => $amount];

        static::assertSame([$expectedClass], $module->wrapperClasses());
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function amountProvider(): array
    {
        return [
            'default scale value' => [4, 'modularity-negative-margin--4'],
            'numeric ACF value' => ['12', 'modularity-negative-margin--12'],
            'lower bound' => [-2, 'modularity-negative-margin--0'],
            'upper bound' => [30, 'modularity-negative-margin--24'],
        ];
    }

    #[DataProvider('smallScreenAmountProvider')]
    public function testWrapperClassesAddAClampedSmallScreenAmount(
        bool $hasSmallScreenAmount,
        mixed $smallScreenAmount,
        array $expectedClasses
    ): void {
        $module = (new \ReflectionClass(NegativeMargin::class))->newInstanceWithoutConstructor();
        $module->data = ['amount' => 6, 'hasSmallScreenAmount' => $hasSmallScreenAmount, 'smallScreenAmount' => $smallScreenAmount];

        static::assertSame($expectedClasses, $module->wrapperClasses());
    }

    /**
     * @return array<string, array{bool, mixed, array<int, string>}>
     */
    public static function smallScreenAmountProvider(): array
    {
        return [
            'small screen amount turned off' => [false, 2, ['modularity-negative-margin--6']],
            'zero on small screens' => [true, 0, ['modularity-negative-margin--6', 'modularity-negative-margin--small-screen-0']],
            'zero nulled by view data' => [true, null, ['modularity-negative-margin--6', 'modularity-negative-margin--small-screen-0']],
            'numeric ACF value' => [true, '2', ['modularity-negative-margin--6', 'modularity-negative-margin--small-screen-2']],
            'upper bound' => [true, 30, ['modularity-negative-margin--6', 'modularity-negative-margin--small-screen-24']],
        ];
    }
}
