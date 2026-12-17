<?php

namespace Municipio\SchemaData\ExternalContent\Filter\WordTokenizer;

use PHPUnit\Framework\TestCase;

class WordTokenizerTest extends TestCase
{
    public function testTokenizeSplitsOnNonWordCharacters(): void
    {
        $this->assertSame(['Modern', 'art', 'äpple', '42'], (new WordTokenizer())->tokenize(' Modern, art & äpple (42)!'));
    }

    public function testTokenizeReturnsEmptyArrayForNoWords(): void
    {
        $this->assertSame([], (new WordTokenizer())->tokenize(' ,.- '));
    }

    public function testTokenizeRejectsInvalidUtf8(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new WordTokenizer())->tokenize("\xff");
    }
}
