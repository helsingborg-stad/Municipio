<?php

declare(strict_types=1);

namespace Municipio\PostsList\ViewCallableProviders\Schema\ExhibitionEvent;

use DateTime;
use Municipio\PostObject\NullPostObject;
use Municipio\Schema\BaseType;
use Municipio\Schema\Schema;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\_x;
use WpService\Contracts\WpDate;
use WpService\Contracts\WpTimezone;

class GetOccasionTextTest extends TestCase
{
    #[TestDox('It returns null when startDate is null')]
    public function testReturnsNullWhenStartDateIsNull(): void
    {
        $schema = Schema::exhibitionEvent()->setProperty('startDate', null)->setProperty('endDate', null);
        $post = new class($schema) extends NullPostObject {
            public function __construct(
                private BaseType $schema,
            ) {}

            public function getSchema(): BaseType
            {
                return $this->schema;
            }
        };

        $provider = new GetOccasionText($this->getWpService());
        $callable = $provider->getCallable();

        static::assertNull($callable($post));
    }

    #[TestDox('It returns correct occasion text when startDate and endDate are provided')]
    public function testReturnsCorrectOccasionTextWhenStartAndEndDateProvided(): void
    {
        $schema = Schema::exhibitionEvent()
            ->setProperty('startDate', '2024-01-15')
            ->setProperty('endDate', '2024-02-15');
        $post = new class($schema) extends NullPostObject {
            public function __construct(
                private BaseType $schema,
            ) {}

            public function getSchema(): BaseType
            {
                return $this->schema;
            }
        };

        $provider = new GetOccasionText($this->getWpService());
        $callable = $provider->getCallable();

        static::assertSame('15 Jan 2024 - 15 Feb 2024', $callable($post));
    }

    #[TestDox('It returns correct occasion text when only startDate is provided')]
    public function testReturnsCorrectOccasionTextWhenOnlyStartDateProvided(): void
    {
        $schema = Schema::exhibitionEvent()->setProperty('startDate', '2024-03-10')->setProperty('endDate', null);
        $post = new class($schema) extends NullPostObject {
            public function __construct(
                private BaseType $schema,
            ) {}

            public function getSchema(): BaseType
            {
                return $this->schema;
            }
        };
        $provider = new GetOccasionText($this->getWpService());
        $callable = $provider->getCallable();
        static::assertSame('10 Mar 2024 - until further notice', $callable($post));
    }

    #[TestDox('It handles schema data being DateTime objects')]
    public function testHandlesSchemaDataBeingDateTimeObjects(): void
    {
        $schema = Schema::exhibitionEvent()
            ->setProperty('startDate', new DateTime('2024-04-05'))
            ->setProperty('endDate', new DateTime('2024-05-05'));
        $post = new class($schema) extends NullPostObject {
            public function __construct(
                private BaseType $schema,
            ) {}

            public function getSchema(): BaseType
            {
                return $this->schema;
            }
        };

        $provider = new GetOccasionText($this->getWpService());
        $callable = $provider->getCallable();

        static::assertSame('5 Apr 2024 - 5 May 2024', $callable($post));
    }

    /**
     * Verifies that a UTC instant crossing midnight uses the local date.
     */
    public function testDisplaysLocalDateForUtcInstant(): void
    {
        $schema = Schema::exhibitionEvent()
            ->setProperty('startDate', new DateTime('2027-02-27T23:30:00Z'));
        $post = new class($schema) extends NullPostObject {
            public function __construct(private BaseType $schema) {}

            public function getSchema(): BaseType
            {
                return $this->schema;
            }
        };
        $provider = new GetOccasionText($this->getWpService());

        $result = $provider->getCallable()($post);

        static::assertSame('28 Feb 2027 - until further notice', $result);
    }

    /**
     * Creates a localized date formatter.
     */
    private function getWpService(): WpDate&WpTimezone&_x
    {
        return new class implements WpDate, WpTimezone, _x {
            public function wpDate(string $format, ?int $timestamp = null, ?\DateTimeZone $timezone = null): string|false
            {
                return (new \DateTimeImmutable('@' . ($timestamp ?? time())))
                    ->setTimezone($timezone ?? $this->wpTimezone())
                    ->format($format);
            }

            public function wpTimezone(): \DateTimeZone
            {
                return new \DateTimeZone('Europe/Stockholm');
            }

            public function _x($text, $context, $domain = 'default'): string
            {
                return $text;
            }
        };
    }
}
