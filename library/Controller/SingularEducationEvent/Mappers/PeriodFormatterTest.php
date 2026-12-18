<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PeriodFormatterTest extends TestCase
{
    #[TestDox('formats $_dataName')]
    #[DataProvider('periodsProvider')]
    public function testFormat(?array $period, ?string $expected): void
    {
        $wpService = new FakeWpService(['_x' => static fn(string $text) => $text]);

        static::assertSame($expected, (new PeriodFormatter($wpService))->format($period));
    }

    public static function periodsProvider(): array
    {
        return [
            'a period with both dates' => [['from' => '2027-01-10', 'until' => '2027-06-14'], '2027-01-10 – 2027-06-14'],
            'a period with only a start' => [['from' => '2027-01-10', 'until' => null], 'From 2027-01-10'],
            'a period with only an end' => [['from' => null, 'until' => '2027-06-14'], 'Until 2027-06-14'],
            'no period' => [null, null],
        ];
    }
}
