<?php

namespace Municipio\PostObject\Language;

use AcfService\Implementations\FakeAcfService;
use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostLanguageResolverTest extends TestCase
{
    #[TestDox('returns the post language when it differs from the site language')]
    public function testReturnsPostLanguageWhenItDiffersFromSiteLanguage()
    {
        $this->assertSame('en', $this->resolve(fieldValue: 'en', siteLanguage: 'sv-SE'));
    }

    #[TestDox('returns the post language in lower case')]
    public function testReturnsPostLanguageInLowerCase()
    {
        $this->assertSame('en-gb', $this->resolve(fieldValue: 'en-GB', siteLanguage: 'sv-SE'));
    }

    #[TestDox('returns null when $_dataName')]
    #[DataProvider('noLanguageProvider')]
    public function testReturnsNull(mixed $fieldValue)
    {
        $this->assertNull($this->resolve(fieldValue: $fieldValue, siteLanguage: 'sv-SE'));
    }

    public static function noLanguageProvider(): array
    {
        return [
            'the post language equals the site language' => ['SV-se'],
            'the post language is auto'                  => ['auto'],
            'the field is empty'                         => [''],
            'the field is missing'                       => [false],
            'the field is null'                          => [null],
        ];
    }

    #[TestDox('reads the lang field of the post')]
    public function testReadsLangFieldOfThePost()
    {
        $acfService = new FakeAcfService(['getField' => fn() => 'en']);
        $postObject = $this->createStub(PostObjectInterface::class);
        $postObject->method('getId')->willReturn(42);

        (new PostLanguageResolver($this->getWpService('sv-SE'), $acfService))->resolve($postObject);

        $this->assertSame(['lang', 42], array_slice($acfService->methodCalls['getField'][0], 0, 2));
    }

    private function resolve(mixed $fieldValue, string $siteLanguage): ?string
    {
        $resolver = new PostLanguageResolver(
            $this->getWpService($siteLanguage),
            new FakeAcfService(['getField' => fn() => $fieldValue])
        );

        return $resolver->resolve($this->createStub(PostObjectInterface::class));
    }

    private function getWpService(string $siteLanguage): FakeWpService
    {
        return new FakeWpService(['getBloginfo' => fn() => $siteLanguage]);
    }
}
