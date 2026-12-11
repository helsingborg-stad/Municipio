<?php

namespace Modularity\Module\Breadcrumbs\Navigation;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class ArchiveLabelResolverTest extends TestCase
{
    #[TestDox('resolve() prefers the current page title on archive pages')]
    public function testPrefersCurrentPageTitleOnArchivePages(): void
    {
        $resolver = new ArchiveLabelResolver(new FakeWpService([
            'isArchive'   => true,
            'getTheTitle' => fn ($id) => $id === 10748 ? 'Talent & Research' : '',
        ]));

        $this->assertSame('Talent & Research', $resolver->resolve(10748, 'Akademi, utbildning & forskning'));
    }

    #[TestDox('resolve() falls back to the archive object label outside archive pages')]
    public function testFallsBackOutsideArchivePages(): void
    {
        $resolver = new ArchiveLabelResolver(new FakeWpService([
            'isArchive'   => false,
            'getTheTitle' => 'Talent & Research',
        ]));

        $this->assertSame('Akademi, utbildning & forskning', $resolver->resolve(10748, 'Akademi, utbildning & forskning'));
    }

    #[TestDox('resolve() falls back to the archive object label when the page has no title')]
    public function testFallsBackWhenPageHasNoTitle(): void
    {
        $resolver = new ArchiveLabelResolver(new FakeWpService([
            'isArchive'   => true,
            'getTheTitle' => '',
        ]));

        $this->assertSame('Fallback', $resolver->resolve(5, 'Fallback'));
    }
}
