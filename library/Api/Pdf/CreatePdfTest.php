<?php

declare(strict_types=1);

namespace Municipio\Api\Pdf;

use Dompdf\Dompdf;
use Municipio\Helper\FileConverters\FileConverterInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\WpHttpValidateUrl;

class CreatePdfTest extends TestCase
{
    #[TestDox('does not execute PHP embedded in the HTML')]
    public function testDoesNotExecuteEmbeddedPhp()
    {
        unset($GLOBALS['pdfEmbeddedPhpExecuted']);

        $this->createDocument(
            '<p>Text</p><script class="pdf-script" type="text/php">$GLOBALS["pdfEmbeddedPhpExecuted"] = true;</script>'
        );

        static::assertArrayNotHasKey('pdfEmbeddedPhpExecuted', $GLOBALS);
    }

    #[TestDox('replaces table of contents placeholders with the page each chapter starts on')]
    public function testReplacesTableOfContentsPlaceholders()
    {
        $content = $this->getContent($this->createDocument(
            '<p>First %%CH1%%</p><p>Second %%CH2%%</p>'
            . '<article data-pdf-chapter="1" style="page-break-before: always">' . str_repeat('<p>Text</p>', 80) . '</article>'
            . '<article data-pdf-chapter="2" style="page-break-before: always">Text</article>'
        ));

        static::assertStringContainsString('(First 2)', $content);
        static::assertMatchesRegularExpression('/\(Second [4-9]\)/', $content);
        static::assertStringNotContainsString('%%CH', $content);
    }

    #[TestDox('validates the URL of images, styles and fonts before fetching them')]
    public function testValidatesRemoteUrls()
    {
        $urls      = [];
        $wpService = $this->createStub(WpHttpValidateUrl::class);
        $wpService->method('wpHttpValidateUrl')->willReturnCallback(static function (string $url) use (&$urls) {
            $urls[] = $url;
            return false;
        });

        $this->createDocument(
            '<link rel="stylesheet" href="http://remote.test/link.css">'
            . '<style>@import url("http://remote.test/import.css");'
            . '@font-face { font-family: Remote; src: url(http://remote.test/font.ttf) format("truetype"); }</style>'
            . '<img src="http://remote.test/image.png">'
            . '<div style="background-image: url(https://remote.test/background.png)">Text</div>',
            $wpService
        );

        static::assertContains('http://remote.test/link.css', $urls);
        static::assertContains('http://remote.test/import.css', $urls);
        static::assertContains('http://remote.test/font.ttf', $urls);
        static::assertContains('http://remote.test/image.png', $urls);
        static::assertContains('https://remote.test/background.png', $urls);
    }

    private function createDocument(string $body, ?WpHttpValidateUrl $wpService = null): Dompdf
    {
        $createPdf = new CreatePdf(
            $this->createStub(PdfHelperInterface::class),
            $this->createStub(FileConverterInterface::class),
            $wpService ?? $this->createStub(WpHttpValidateUrl::class)
        );

        return $createPdf->createDocument('<html><body>' . $body . '</body></html>');
    }

    private function getContent(Dompdf $document): string
    {
        return implode("\n", array_column($document->getCanvas()->get_cpdf()->objects, 'c'));
    }
}
