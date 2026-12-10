<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Rest;

use Municipio\SchemaData\Config\SchemaDataConfigInterface;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigFactory;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums\Relation;
use Municipio\SchemaData\ExternalContent\Preview\SourceConfigFromSettings;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewFactoryInterface;
use Municipio\SchemaData\ExternalContent\Preview\SourceSettingsValidator;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewInterface;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewResult;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class AjaxPreviewSourceTest extends TestCase
{
    #[TestDox('addHooks() registers the admin-ajax action')]
    public function testAddHooksRegistersAjaxAction(): void
    {
        $wpService = $this->wpService();
        $this->endpoint($this->createMock(SourcePreviewFactoryInterface::class), $wpService)->addHooks();

        $this->assertSame('wp_ajax_' . AjaxPreviewSource::ACTION, $wpService->methodCalls['addAction'][0][0]);
    }

    #[TestDox('handle() rejects requests with an invalid nonce')]
    public function testHandleRejectsInvalidNonce(): void
    {
        $wpService = $this->wpService(['checkAjaxReferer' => false]);
        $this->endpoint($this->createMock(SourcePreviewFactoryInterface::class), $wpService)->handle();

        $this->assertSame(403, $wpService->methodCalls['wpSendJsonError'][0][1]);
    }

    #[TestDox('handle() rejects users without manage_options')]
    public function testHandleRejectsUnauthorizedUsers(): void
    {
        $wpService = $this->wpService(['currentUserCan' => false]);
        $this->endpoint($this->createMock(SourcePreviewFactoryInterface::class), $wpService)->handle();

        $this->assertSame(403, $wpService->methodCalls['wpSendJsonError'][0][1]);
    }

    #[TestDox('preview() reports missing required fields without reading the source')]
    public function testPreviewValidatesRequiredFields(): void
    {
        $factory = $this->createMock(SourcePreviewFactoryInterface::class);
        $factory->expects($this->never())->method('create');

        $result = $this->endpoint($factory)->preview(['post_type' => 'event', 'source_type' => 'typesense', 'rules' => [['property_path' => '', 'operator' => 'EQUALS', 'value' => 'x']]]);

        $this->assertFalse($result['ok']);
        $this->assertContains('Enter a host name.', $result['errors']);
        $this->assertContains('Rule 1 is missing a property path.', $result['errors']);
    }

    #[TestDox('preview() builds the config from unsaved values and returns the preview result')]
    public function testPreviewReturnsResult(): void
    {
        $captured = null;
        $preview  = $this->createMock(SourcePreviewInterface::class);
        $preview->method('preview')->willReturnCallback(function (SourceConfigInterface $config) use (&$captured) {
            $captured = $config;
            return new SourcePreviewResult(10, 2, []);
        });
        $factory = $this->createMock(SourcePreviewFactoryInterface::class);
        $factory->method('create')->willReturn($preview);

        $result = $this->endpoint($factory)->preview([
            'post_type'                   => 'event',
            'source_type'                 => 'typesense',
            'source_typesense_host'       => 'example.com',
            'source_typesense_port'       => '443',
            'source_typesense_collection' => 'Event',
            'rules_relation'              => 'AND',
            'rules'                       => [['property_path' => 'name', 'operator' => 'CONTAINS', 'value' => 'concert']],
        ]);

        $this->assertSame(['ok' => true, 'total' => 10, 'matched' => 2, 'samples' => [], 'query' => ''], $result);
        $this->assertSame('example.com', $captured->getSourceTypesenseHost());
        $this->assertSame('https', $captured->getSourceTypesenseProtocol());
        $this->assertSame('Event', $captured->getSchemaType());
        $this->assertSame(Relation::AND, $captured->getFilterDefinition()->getRuleSets()[0]->getRelation());
        $this->assertSame('name', $captured->getFilterDefinition()->getRuleSets()[0]->getRules()[0]->getPropertyPath());
    }

    #[TestDox('preview() returns the message of source errors')]
    public function testPreviewReturnsSourceErrors(): void
    {
        $preview = $this->createMock(SourcePreviewInterface::class);
        $preview->method('preview')->willThrowException(new ExternalContentException('Typesense responded with status 401.'));
        $factory = $this->createMock(SourcePreviewFactoryInterface::class);
        $factory->method('create')->willReturn($preview);

        $result = $this->endpoint($factory)->preview(['post_type' => 'event', 'source_type' => 'json', 'source_json_file_path' => '/tmp/a.json']);

        $this->assertSame(['ok' => false, 'message' => 'Typesense responded with status 401.'], $result);
    }

    private function endpoint(SourcePreviewFactoryInterface $factory, ?FakeWpService $wpService = null): AjaxPreviewSource
    {
        $schemaDataConfig = $this->createMock(SchemaDataConfigInterface::class);
        $schemaDataConfig->method('tryGetSchemaTypeFromPostType')->willReturnCallback(fn($postType) => $postType === 'event' ? 'Event' : null);
        $wpService ??= $this->wpService();

        return new AjaxPreviewSource(
            $factory,
            new SourceSettingsValidator($schemaDataConfig, $wpService),
            new SourceConfigFromSettings(new SourceConfigFactory($schemaDataConfig, $wpService), $schemaDataConfig),
            $wpService,
        );
    }

    private function wpService(array $overrides = []): FakeWpService
    {
        return new FakeWpService($overrides + [
            'addAction'         => true,
            'checkAjaxReferer'  => true,
            'currentUserCan'    => true,
            'wpSendJsonError'   => null,
            'wpSendJsonSuccess' => null,
            'wpUnslash'         => fn($value) => $value,
            '__'                => fn($text) => $text,
            'getOption'         => null,
            'getOptions'        => [],
        ]);
    }
}
