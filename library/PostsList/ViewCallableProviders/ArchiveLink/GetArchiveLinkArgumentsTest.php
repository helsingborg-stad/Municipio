<?php

namespace Municipio\PostsList\ViewCallableProviders\ArchiveLink;

use Municipio\PostsList\Config\GetPostsConfig\DefaultGetPostsConfig;
use Municipio\PostsList\Config\GetPostsConfig\GetPostsConfigInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\__;
use WpService\Contracts\GetPostTypeArchiveLink;
use WpService\Contracts\GetPostTypeObject;

class GetArchiveLinkArgumentsTest extends TestCase
{
    #[TestDox('returns no arguments when the archive link is disabled')]
    public function testReturnsEmptyWhenDisabled(): void
    {
        $callable = (new GetArchiveLinkArguments(
            $this->createConfig(false, 'event'),
            $this->createWpService('https://example.test/event/', 'Evenemang', '%ssarkivet'),
        ))->getCallable();

        $this->assertSame([], $callable());
    }

    #[TestDox('returns no arguments when the post type has no archive')]
    public function testReturnsEmptyWhenArchiveLinkIsMissing(): void
    {
        $callable = (new GetArchiveLinkArguments(
            $this->createConfig(true, 'event'),
            $this->createWpService(false, 'Evenemang', '%sarkivet'),
        ))->getCallable();

        $this->assertSame([], $callable());
    }

    #[TestDox('uses the post type archive URL and a translatable label')]
    public function testReturnsArchiveLinkForEvents(): void
    {
        $callable = (new GetArchiveLinkArguments(
            $this->createConfig(true, 'event'),
            $this->createWpService('https://example.test/event/', 'Evenemang', '%ssarkivet'),
        ))->getCallable();

        $this->assertSame([
            'text' => 'Evenemangsarkivet',
            'href' => 'https://example.test/event/',
        ], $callable());
    }

    #[TestDox('falls back to the archive label when the post type has no name')]
    public function testFallsBackWhenPostTypeNameIsMissing(): void
    {
        $callable = (new GetArchiveLinkArguments(
            $this->createConfig(true, 'event'),
            $this->createWpService('https://example.test/event/', '', 'Archive'),
        ))->getCallable();

        $this->assertSame([
            'text' => 'Archive',
            'href' => 'https://example.test/event/',
        ], $callable());
    }

    private function createConfig(bool $enabled, string $postType): GetPostsConfigInterface
    {
        return new class ($enabled, $postType) extends DefaultGetPostsConfig {
            public function __construct(private bool $enabled, private string $postType)
            {
            }

            public function archiveLinkEnabled(): bool
            {
                return $this->enabled;
            }

            public function getPostTypes(): array
            {
                return [$this->postType];
            }
        };
    }

    private function createWpService(string|false $archiveLink, string $postTypeName, string $translatedFormat): __&GetPostTypeArchiveLink&GetPostTypeObject
    {
        return new class ($archiveLink, $postTypeName, $translatedFormat) implements __, GetPostTypeArchiveLink, GetPostTypeObject {
            public function __construct(
                private string|false $archiveLink,
                private string $postTypeName,
                private string $translatedFormat,
            ) {
            }

            public function __(string $text, string $domain = 'default'): string
            {
                if ($text === '%s archive') {
                    return $this->translatedFormat;
                }

                return $text;
            }

            public function getPostTypeArchiveLink(string $postType): string|false
            {
                return $this->archiveLink;
            }

            public function getPostTypeObject(string $postType): \WP_Post_Type|null
            {
                if ($this->postTypeName === '') {
                    return null;
                }

                $postTypeObject = new \WP_Post_Type($postType);
                $postTypeObject->labels = (object) ['name' => $this->postTypeName];

                return $postTypeObject;
            }
        };
    }
}
