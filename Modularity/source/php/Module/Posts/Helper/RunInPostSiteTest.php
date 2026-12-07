<?php

declare(strict_types=1);

namespace Modularity\Module\Posts\Helper;

use Municipio\Helper\SiteSwitcher\Contracts\RunInSite;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class RunInPostSiteTest extends TestCase
{
    #[TestDox('runs the wrapped callable in the site of the post')]
    public function testRunsWrappedCallableInSiteOfPost()
    {
        $siteSwitcher = $this->getSiteSwitcher();
        $post         = $this->createStub(PostObjectInterface::class);
        $post->method('getBlogId')->willReturn(7);

        $wrapped = $this->createRunInPostSite($siteSwitcher)->wrap(static fn() => 'result');

        static::assertSame('result', $wrapped($post));
        static::assertSame([7], $siteSwitcher->siteIds);
    }

    #[TestDox('runs the wrapped callable without switching site when the post is from the current site')]
    public function testRunsWrappedCallableWithoutSwitchingForCurrentSite()
    {
        $siteSwitcher = $this->getSiteSwitcher();
        $post         = $this->createStub(PostObjectInterface::class);
        $post->method('getBlogId')->willReturn(1);

        $wrapped = $this->createRunInPostSite($siteSwitcher, currentSiteId: 1)->wrap(static fn() => 'result');

        static::assertSame('result', $wrapped($post));
        static::assertSame([], $siteSwitcher->siteIds);
    }

    #[TestDox('passes the post and the other arguments to the wrapped callable')]
    public function testPassesPostAndArgumentsToWrappedCallable()
    {
        $post    = $this->createStub(PostObjectInterface::class);
        $wrapped = $this->createRunInPostSite($this->getSiteSwitcher())->wrap(
            static fn(PostObjectInterface $passedPost, int $number) => [$passedPost, $number]
        );

        static::assertSame([$post, 20], $wrapped($post, 20));
    }

    private function createRunInPostSite(RunInSite $siteSwitcher, int $currentSiteId = 1): RunInPostSite
    {
        return new RunInPostSite($siteSwitcher, new FakeWpService(['getCurrentBlogId' => $currentSiteId]));
    }

    private function getSiteSwitcher(): RunInSite
    {
        return new class implements RunInSite {
            /** @var int[] */
            public array $siteIds = [];

            public function runInSite(int $siteId, callable $callable, mixed $callableContext = null): mixed
            {
                $this->siteIds[] = $siteId;

                return $callableContext !== null ? $callable($callableContext) : $callable();
            }
        };
    }
}
