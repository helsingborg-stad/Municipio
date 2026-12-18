<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Acf;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class FilterRulesValueTest extends TestCase
{
    #[TestDox('normalize() keeps valid groups and rules')]
    public function testNormalizeKeepsValidGroupsAndRules(): void
    {
        $value = [
            [['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event']],
            [['property_path' => 'name', 'operator' => 'NOT_CONTAINS', 'value' => 'cancelled']],
        ];

        $this->assertSame($value, FilterRulesValue::normalize($value));
    }

    #[TestDox('normalize() drops rules without a property path, empty groups and malformed entries')]
    public function testNormalizeDropsIncompleteEntries(): void
    {
        $this->assertSame(
            [[['property_path' => 'name', 'operator' => 'EQUALS', 'value' => '']]],
            FilterRulesValue::normalize([
                [['property_path' => '  ', 'operator' => 'EQUALS', 'value' => 'x'], 'not a rule', ['property_path' => ' name ']],
                [['property_path' => '']],
                'not a group',
            ])
        );
    }

    #[TestDox('normalize() falls back to EQUALS for unknown operators and turns values into strings')]
    public function testNormalizeSanitizesOperatorsAndValues(): void
    {
        $this->assertSame(
            [[
                ['property_path' => 'a', 'operator' => 'EQUALS', 'value' => '5'],
                ['property_path' => 'b', 'operator' => 'EQUALS', 'value' => ''],
            ]],
            FilterRulesValue::normalize([[
                ['property_path' => 'a', 'operator' => 'DROP TABLE', 'value' => 5],
                ['property_path' => 'b', 'value' => ['nested']],
            ]])
        );
    }

    #[TestDox('normalize() returns no groups for values that are not lists of groups')]
    #[DataProvider('emptyValues')]
    public function testNormalizeReturnsNoGroupsForEmptyValues(mixed $value): void
    {
        $this->assertSame([], FilterRulesValue::normalize($value));
    }

    public static function emptyValues(): array
    {
        return ['null' => [null], 'empty string' => [''], 'count from an old repeater' => ['2'], 'empty array' => [[]]];
    }

    #[TestDox('hasRuleWithoutPropertyPath() finds rules with an empty property path')]
    public function testHasRuleWithoutPropertyPath(): void
    {
        $this->assertTrue(FilterRulesValue::hasRuleWithoutPropertyPath([[['property_path' => 'a']], [['property_path' => ' ']]]));
        $this->assertFalse(FilterRulesValue::hasRuleWithoutPropertyPath([[['property_path' => 'a']]]));
        $this->assertFalse(FilterRulesValue::hasRuleWithoutPropertyPath(''));
    }
}
