<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class UrlsTest extends TestCase
{
    #[TestDox('keeps http(s) URLs and mailto: links with a valid address')]
    public function testKeepsValidUrls(): void
    {
        static::assertSame('https://example.com/a?b=1', Urls::sanitize('https://example.com/a?b=1'));
        static::assertSame('http://example.com', Urls::sanitize('http://example.com'));
        static::assertSame('mailto:info@example.com', Urls::sanitize('mailto:info@example.com'));
    }

    #[TestDox('drops other schemes, invalid values and non-strings')]
    public function testDropsOtherValues(): void
    {
        static::assertNull(Urls::sanitize('javascript:alert(1)'));
        static::assertNull(Urls::sanitize('JavaScript://example.com/%0Aalert(1)'));
        static::assertNull(Urls::sanitize('ftp://example.com/file'));
        static::assertNull(Urls::sanitize('mailto:not-an-address'));
        static::assertNull(Urls::sanitize('not a url'));
        static::assertNull(Urls::sanitize(['https://example.com']));
    }
}
