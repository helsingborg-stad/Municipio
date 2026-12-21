<?php

declare(strict_types=1);

namespace Municipio\PostsList\ViewCallableProviders\Schema\EducationEvent;

use DateTimeZone;
use Municipio\PostObject\NullPostObject;
use Municipio\Schema\BaseType;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class GetRunPeriodTest extends TestCase
{
    #[TestDox('returns the run period of $_dataName')]
    #[DataProvider('schemasProvider')]
    public function testGetRunPeriod(BaseType $schema, ?string $expected): void
    {
        $post = new class($schema) extends NullPostObject {
            public function __construct(
                private BaseType $schema,
            ) {}

            public function getSchema(): BaseType
            {
                return $this->schema;
            }
        };

        $wpService = new FakeWpService([
            '_x' => static fn(string $text) => $text,
            'wpTimezone' => new DateTimeZone('Europe/Stockholm'),
            'wpDate' => static fn(string $format, int $timestamp) => (new \DateTimeImmutable('@' . $timestamp))
                ->setTimezone(new DateTimeZone('Europe/Stockholm'))
                ->format($format),
        ]);

        static::assertSame($expected, (new GetRunPeriod($wpService))->getCallable()($post));
    }

    public static function schemasProvider(): array
    {
        return [
            'an education event without occasions' => [
                Schema::educationEvent()->startDate('2027-01-10T08:00:00Z')->endDate('2027-06-14T22:00:00Z'),
                '2027-01-10 - 2027-06-15',
            ],
            'an education event with only an end date' => [
                Schema::educationEvent()->endDate('2027-06-01T10:00:00Z'),
                'Until 2027-06-01',
            ],
            'an education event with occasions, which show instead' => [
                Schema::educationEvent()
                    ->startDate('2027-01-10T08:00:00Z')
                    ->eventSchedule([Schema::schedule()->startDate('2027-01-10T08:00:00Z')->endDate('2027-01-10T10:00:00Z')]),
                null,
            ],
            'an education event without dates' => [Schema::educationEvent(), null],
            'an event' => [Schema::event()->startDate('2027-01-10T08:00:00Z'), null],
        ];
    }
}
