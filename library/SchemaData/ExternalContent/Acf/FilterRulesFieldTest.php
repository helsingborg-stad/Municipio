<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Acf;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

class FilterRulesFieldTest extends TestCase
{
    #[TestDox('renders every group with a heading and every rule with named inputs')]
    public function testRendersGroupsAndRules(): void
    {
        $html = $this->field()->renderField('acf[field_x][row-0][field_y]', [
            [
                ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event'],
                ['property_path' => 'organizer.name', 'operator' => 'EQUALS', 'value' => 'Dunkers'],
            ],
            [['property_path' => 'keywords.name', 'operator' => 'NOT_EQUALS', 'value' => 'fotopris']],
        ]);

        $this->assertSame(1, substr_count($html, '<h4 class="mun-filter-rules__heading">Import objects if</h4>'));
        $this->assertSame(1, substr_count($html, '<h4 class="mun-filter-rules__heading">and</h4>'));
        $this->assertStringContainsString('<input type="hidden" name="acf[field_x][row-0][field_y]" value="">', $html);
        $this->assertStringContainsString('name="acf[field_x][row-0][field_y][0][1][property_path]" value="organizer.name"', $html);
        $this->assertStringContainsString('name="acf[field_x][row-0][field_y][1][0][operator]"', $html);
        $this->assertStringContainsString('<option value="NOT_EQUALS" selected>is not equal to</option>', $html);
        // Three rules plus the template.
        $this->assertSame(4, substr_count($html, 'class="button mun-filter-rules__add-rule">or</button>'));
    }

    #[TestDox('the rule template has no input names and the "and" heading is hidden without groups')]
    public function testRendersEmptyField(): void
    {
        $html = $this->field()->renderField('acf[x]', []);

        $this->assertStringContainsString('<h4 class="mun-filter-rules__heading mun-filter-rules__add-heading" hidden>and</h4>', $html);
        $template = substr($html, strpos($html, '<template'));
        $this->assertStringNotContainsString(' name="', $template);
        $this->assertStringContainsString('data-key="property_path"', $template);
    }

    #[TestDox('values and translations are escaped')]
    public function testEscapesOutput(): void
    {
        $html = $this->field()->renderField('acf[x]', [[['property_path' => '"><script>', 'operator' => 'EQUALS', 'value' => '<b>']]]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('value="&quot;&gt;&lt;script&gt;"', $html);
    }

    #[TestDox('loaded and saved values are normalized')]
    public function testValuesAreNormalized(): void
    {
        $field = $this->field();
        $value = [[['property_path' => ' name ', 'operator' => 'CONTAINS', 'value' => 'art']], [['property_path' => '']]];
        $normalized = [[['property_path' => 'name', 'operator' => 'CONTAINS', 'value' => 'art']]];

        $this->assertSame($normalized, $field->load_value($value, 'options', []));
        $this->assertSame($normalized, $field->update_value($value, 'options', []));
        $this->assertSame([], $field->update_value('', 'options', []));
    }

    #[TestDox('a source without stored filters shows its legacy rules as groups')]
    public function testLoadsLegacyRulesWhenNoValueIsStored(): void
    {
        $options = [
            'options_external_content_sources_1_rules'                 => '2',
            'options_external_content_sources_1_rules_0_property_path' => '@type',
            'options_external_content_sources_1_rules_0_operator'      => 'EQUALS',
            'options_external_content_sources_1_rules_0_value'         => 'Event',
            'options_external_content_sources_1_rules_1_property_path' => 'name',
            'options_external_content_sources_1_rules_1_operator'      => 'CONTAINS',
            'options_external_content_sources_1_rules_1_value'         => 'art',
        ];
        $field = $this->field(fn($option, $default = false) => $options[$option] ?? $default);
        $acfField = ['name' => 'external_content_sources_1_filters'];

        $this->assertSame(
            [[
                ['property_path' => '@type', 'operator' => 'EQUALS', 'value' => 'Event'],
                ['property_path' => 'name', 'operator' => 'CONTAINS', 'value' => 'art'],
            ]],
            $field->load_value(null, 'options', $acfField)
        );
        $this->assertSame([], $field->load_value([], 'options', $acfField), 'A stored value wins.');
        $this->assertSame([], $field->load_value(null, 123, $acfField), 'Only option pages have legacy rules.');
        $this->assertSame([], $field->load_value(null, 'options', ['name' => 'external_content_sources_0_filters']));
    }

    #[TestDox('a rule without a property path fails validation')]
    public function testValidatesPropertyPaths(): void
    {
        $field = $this->field();

        $this->assertSame('Every rule needs a property path.', $field->validate_value(true, [[['property_path' => '']]], [], 'input'));
        $this->assertTrue($field->validate_value(true, [[['property_path' => 'name']]], [], 'input'));
        $this->assertSame('Required', $field->validate_value('Required', '', [], 'input'));
    }

    #[TestDox('the script and styles are enqueued')]
    public function testEnqueuesAssets(): void
    {
        $enqueue = $this->createMock(EnqueueManagerInterface::class);
        $added = [];
        $enqueue->method('add')->willReturnCallback(function (string $src) use (&$added, $enqueue) {
            $added[] = $src;
            return $enqueue;
        });

        (new FilterRulesField($this->wpService(), $enqueue))->input_admin_enqueue_scripts();

        $this->assertSame(['css/external-content-filter-rules.css', 'js/external-content-filter-rules.js'], $added);
    }

    private function field(?callable $getOption = null): FilterRulesField
    {
        return new FilterRulesField($this->wpService($getOption), $this->createMock(EnqueueManagerInterface::class));
    }

    private function wpService(?callable $getOption = null): FakeWpService
    {
        return new FakeWpService([
            'getOption' => $getOption ?? fn($option, $default = false) => $default,
            '__' => fn(string $text) => $text,
            'escAttr' => fn(string $text) => htmlspecialchars($text, ENT_QUOTES),
            'escHtml' => fn(string $text) => htmlspecialchars($text, ENT_QUOTES),
        ]);
    }
}
