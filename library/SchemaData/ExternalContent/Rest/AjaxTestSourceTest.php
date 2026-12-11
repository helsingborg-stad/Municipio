<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Rest;

use Municipio\ProgressReporter\AjaxAction\RecordingProgressReporter;
use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewFactoryInterface;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewInterface;
use Municipio\SchemaData\ExternalContent\Preview\SourcePreviewResult;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class AjaxTestSourceTest extends TestCase
{
    protected function tearDown(): void
    {
        $_GET = [];
    }

    #[TestDox('reports matched and total objects and the Typesense filter')]
    public function testReportsResult(): void
    {
        $_GET['post_type'] = 'event';

        static::assertSame(
            ['1 of 1636 objects in the source match the filter. Typesense filter: name:x'],
            $this->handle(static fn($preview) => $preview->willReturn(new SourcePreviewResult(1636, 1, 'name:x'))),
        );
    }

    #[TestDox('suggests checking the rules when nothing matches')]
    public function testReportsNoMatches(): void
    {
        $_GET['post_type'] = 'event';

        static::assertSame(
            ['0 of 5 objects in the source match the filter. Check the filter rules.'],
            $this->handle(static fn($preview) => $preview->willReturn(new SourcePreviewResult(5, 0))),
        );
    }

    #[TestDox('reports errors from the source')]
    public function testReportsErrors(): void
    {
        $_GET['post_type'] = 'event';

        static::assertSame(
            ['Typesense responded with status 401.'],
            $this->handle(static fn($preview) => $preview->willThrowException(new ExternalContentException('Typesense responded with status 401.'))),
        );
    }

    #[TestDox('refuses post types without a saved source')]
    public function testRefusesUnknownPostType(): void
    {
        $_GET['post_type'] = 'place';

        static::assertSame(
            ['There is no saved source for this post type. Save the settings first.'],
            $this->handle(static fn($preview) => $preview),
        );
    }

    #[TestDox('rejects users who can not manage options')]
    public function testRejectsUnauthorizedUser(): void
    {
        static::assertSame(
            ['You are not allowed to test external content sources.'],
            $this->handle(static fn($preview) => $preview, ['currentUserCan' => false]),
        );
    }

    /**
     * @return string[] The reported messages.
     */
    private function handle(callable $configurePreview, array $wpServiceMethods = []): array
    {
        $config = $this->createMock(SourceConfigInterface::class);
        $config->method('getPostType')->willReturn('event');

        $preview = $this->createMock(SourcePreviewInterface::class);
        $configurePreview($preview->method('preview'));

        $factory = $this->createMock(SourcePreviewFactoryInterface::class);
        $factory->method('create')->willReturn($preview);

        $reporter = new RecordingProgressReporter();

        (new AjaxTestSource([$config], $factory, $reporter, new FakeWpService($wpServiceMethods + [
            'currentUserCan'    => true,
            'checkAjaxReferer'  => true,
            'numberFormatI18n'  => static fn($number): string => (string) $number,
            '__'                => static fn(string $text): string => $text,
        ])))->handleRequest();

        return $reporter->messages;
    }
}
