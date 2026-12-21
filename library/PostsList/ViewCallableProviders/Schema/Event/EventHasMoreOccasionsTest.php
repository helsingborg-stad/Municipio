<?php

declare(strict_types=1);

namespace Municipio\PostsList\ViewCallableProviders\Schema\Event;

use DateTime;
use Municipio\Schema\BaseType;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class EventHasMoreOccasionsTest extends TestCase
{
    #[TestDox('tells whether $_dataName has more than one upcoming occasion')]
    #[DataProvider('eventsProvider')]
    public function testHasMoreOccasions(BaseType $event, bool $expected): void
    {
        $post = new class($event) extends \Municipio\PostObject\NullPostObject {
            public function __construct(
                private BaseType $event,
            ) {}

            public function getSchema(): BaseType
            {
                return $this->event;
            }
        };

        $this->assertSame($expected, (new EventHasMoreOccasions())->getCallable()($post));
    }

    public static function eventsProvider(): array
    {
        $upcoming = fn() => Schema::schedule()->startDate(new DateTime('+1 day'));
        $passed = fn() => Schema::schedule()->startDate(new DateTime('-1 day'));

        return [
            'an event' => [Schema::event()->eventSchedule([$upcoming(), $upcoming()]), true],
            'an education event' => [Schema::educationEvent()->eventSchedule([$upcoming(), $upcoming()]), true],
            'an education event with one upcoming and one passed occasion' => [Schema::educationEvent()->eventSchedule([$upcoming(), $passed()]), false],
            'an education event without occasions' => [Schema::educationEvent(), false],
        ];
    }
}
