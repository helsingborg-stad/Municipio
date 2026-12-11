<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\UI\SettingsPage;

use Municipio\ProgressReporter\UI\AdminProgressActionButton;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class SourceSummaryFieldTest extends TestCase
{
    #[TestDox('addSummaries() adds a summary to each row from the row values')]
    public function testAddsSummaries(): void
    {
        $field = $this->summaryField([])->addSummaries([
            'sub_fields' => [
                ['key' => 'k_post_type', 'name' => 'post_type'],
                ['key' => 'k_source_type', 'name' => 'source_type'],
                ['key' => SourceSummaryField::RULES_FIELD_KEY, 'name' => 'rules', 'sub_fields' => [
                    ['key' => 'k_path', 'name' => 'property_path'],
                    ['key' => SourceSummaryField::OPERATOR_FIELD_KEY, 'name' => 'operator', 'choices' => ['EQUALS' => 'is equal to']],
                    ['key' => 'k_value', 'name' => 'value'],
                ]],
            ],
            'value' => [[
                'k_post_type'                       => 'event',
                'k_source_type'                     => 'json',
                SourceSummaryField::RULES_FIELD_KEY => [['k_path' => 'name', SourceSummaryField::OPERATOR_FIELD_KEY => 'EQUALS', 'k_value' => 'A']],
            ]],
        ]);

        static::assertSame(
            ['summary' => 'event · json · Never · name is equal to “A”', 'postType' => 'event'],
            $field['value'][0][SourceSummaryField::SUMMARY_FIELD_KEY],
        );
    }

    #[TestDox('addSummaries() leaves fields without rows unchanged')]
    public function testLeavesEmptyFieldUnchanged(): void
    {
        static::assertSame(['value' => null], $this->summaryField([])->addSummaries(['value' => null]));
        static::assertFalse($this->summaryField([])->addSummaries(false));
    }

    #[TestDox('renderSummary() renders a test button for a saved source')]
    public function testRendersButtonForSavedSource(): void
    {
        $output = $this->render($this->summaryField([$this->config('event')]), ['summary' => 'event · json', 'postType' => 'event']);

        static::assertStringContainsString('<strong>event · json</strong>', $output);
        static::assertStringContainsString('data-js-progress-url=', $output);
        static::assertStringContainsString('post_type=event', $output);
    }

    #[TestDox('renderSummary() asks to save first when the source is not saved')]
    public function testAsksToSaveUnsavedSource(): void
    {
        $output = $this->render($this->summaryField([$this->config('event')]), ['summary' => 'place', 'postType' => 'place']);

        static::assertStringContainsString('Save the settings to test this source.', $output);
        static::assertStringNotContainsString('data-js-progress-url=', $output);
        static::assertStringContainsString('Save the settings', $this->render($this->summaryField([]), null));
    }

    private function render(SourceSummaryField $summaryField, ?array $value): string
    {
        ob_start();
        $summaryField->renderSummary(['value' => $value]);
        return (string) ob_get_clean();
    }

    private function config(string $postType): SourceConfigInterface
    {
        $config = $this->createMock(SourceConfigInterface::class);
        $config->method('getPostType')->willReturn($postType);
        return $config;
    }

    private function summaryField(array $sourceConfigs): SourceSummaryField
    {
        $wpService = new FakeWpService([
            '__'             => static fn(string $text): string => $text,
            'escHtml'        => static fn(string $text): string => htmlspecialchars($text),
            'escAttr'        => static fn(string $text): string => htmlspecialchars($text),
            'escUrl'         => static fn(string $url): string => $url,
            'adminUrl'       => 'https://example.test/wp-admin/admin-ajax.php',
            'wpNonceUrl'     => static fn(string $url): string => $url . '&_wpnonce=nonce',
            'wpGetSchedules' => [],
        ]);

        return new SourceSummaryField($sourceConfigs, new AdminProgressActionButton($wpService), $wpService);
    }
}
