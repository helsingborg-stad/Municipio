<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V75;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\UpdateOption;

class Version75Test extends TestCase
{
    private const P = 'options_external_content_sources_0';
    private const TYPE_RULE = ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event'];
    private const NAME_RULE = ['property_path' => 'name', 'operator' => 'NOT_CONTAINS', 'value' => 'cancelled'];

    #[TestDox('AND rules become one group per rule, stored as one option with its field key')]
    public function testAndRulesBecomeOneGroupPerRule(): void
    {
        $service = $this->service($this->legacySource('AND'));

        (new Version75($service))->upgradeToVersion();

        $this->assertSame([
            'options_external_content_sources' => '1',
            '_' . self::P . '_filters' => 'field_6940a1c2e3f60',
            self::P . '_filters' => [[self::TYPE_RULE], [self::NAME_RULE]],
        ], $service->options);
    }

    #[TestDox('a missing relation is migrated as OR')]
    public function testMissingRelationIsMigratedAsOr(): void
    {
        $options = $this->legacySource('OR');
        unset($options[self::P . '_rules_relation']);
        $service = $this->service($options);

        (new Version75($service))->upgradeToVersion();

        $this->assertSame([[self::TYPE_RULE, self::NAME_RULE]], $service->options[self::P . '_filters']);
    }

    #[TestDox('OR rules become a single group')]
    public function testOrRulesBecomeOneGroup(): void
    {
        $service = $this->service($this->legacySource('OR'));

        (new Version75($service))->upgradeToVersion();

        $this->assertSame([[self::TYPE_RULE, self::NAME_RULE]], $service->options[self::P . '_filters']);
    }

    #[TestDox('legacy options and their field key references are deleted')]
    public function testLegacyOptionsAreDeleted(): void
    {
        $service = $this->service($this->legacySource('AND'));

        (new Version75($service))->upgradeToVersion();

        $legacy = array_filter(array_keys($service->options), fn($name) => preg_match('/sources_0_rules/', $name));
        $this->assertSame([], array_values($legacy));
    }

    #[TestDox('a source without rules gets no filters')]
    public function testSourceWithoutRulesIsLeftWithoutGroups(): void
    {
        $service = $this->service([
            'options_external_content_sources' => '1',
            self::P . '_rules' => '0',
            self::P . '_rules_relation' => 'OR',
        ]);

        (new Version75($service))->upgradeToVersion();

        $this->assertSame(['options_external_content_sources' => '1'], $service->options);
    }

    #[TestDox('a migrated source is not migrated again, but leftover legacy options are deleted')]
    public function testMigratedSourceIsNotMigratedAgain(): void
    {
        $options = $this->legacySource('OR') + [self::P . '_filters' => ''];
        $service = $this->service($options);

        (new Version75($service))->upgradeToVersion();

        $this->assertSame([
            'options_external_content_sources' => '1',
            self::P . '_filters' => '',
        ], $service->options);
    }

    #[TestDox('running the migration twice gives the same result')]
    public function testMigrationIsIdempotent(): void
    {
        $service = $this->service($this->legacySource('OR'));

        (new Version75($service))->upgradeToVersion();
        $afterFirstRun = $service->options;
        (new Version75($service))->upgradeToVersion();

        $this->assertSame($afterFirstRun, $service->options);
    }

    #[TestDox('a failed write stops the migration before legacy options are deleted')]
    public function testFailedWriteKeepsLegacyOptions(): void
    {
        $service = $this->service($this->legacySource('OR'), failWrites: true);

        try {
            (new Version75($service))->upgradeToVersion();
            $this->fail('Expected exception');
        } catch (\RuntimeException) {
        }

        $this->assertSame($this->legacySource('OR'), $service->options);
    }

    private function legacySource(string $relation): array
    {
        return [
            'options_external_content_sources' => '1',
            self::P . '_rules' => '2',
            '_' . self::P . '_rules' => 'field_67c940e8a3f5d',
            self::P . '_rules_0_property_path' => '@type',
            '_' . self::P . '_rules_0_property_path' => 'field_67c9411ba3f5e',
            self::P . '_rules_0_operator' => 'EQUALS',
            '_' . self::P . '_rules_0_operator' => 'field_67c9413ba3f5f',
            self::P . '_rules_0_value' => 'Event',
            '_' . self::P . '_rules_0_value' => 'field_67c941a5a3f60',
            self::P . '_rules_1_property_path' => 'name',
            self::P . '_rules_1_operator' => 'NOT_CONTAINS',
            self::P . '_rules_1_value' => 'cancelled',
            self::P . '_rules_relation' => $relation,
            '_' . self::P . '_rules_relation' => 'field_693bcb4c6a025',
        ];
    }

    private function service(array $options, bool $failWrites = false): GetOption&UpdateOption&DeleteOption
    {
        return new class ($options, $failWrites) implements GetOption, UpdateOption, DeleteOption {
            public function __construct(public array $options, private bool $failWrites)
            {
            }

            public function getOption(string $option, mixed $defaultValue = false): mixed
            {
                return $this->options[$option] ?? $defaultValue;
            }

            public function updateOption(string $option, mixed $value, bool|null $autoload = null): bool
            {
                if ($this->failWrites) {
                    return false;
                }
                $this->options[$option] = $value;
                return true;
            }

            public function deleteOption(string $option): bool
            {
                $existed = array_key_exists($option, $this->options);
                unset($this->options[$option]);
                return $existed;
            }
        };
    }
}
