<?php

declare(strict_types=1);

namespace Municipio\Api\Pdf;

use Dompdf\Dompdf;
use Municipio\Helper\FileConverters\FileConverterInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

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

    private function createDocument(string $body): Dompdf
    {
        $createPdf = new CreatePdf(
            $this->createStub(PdfHelperInterface::class),
            $this->createStub(FileConverterInterface::class)
        );

        return $createPdf->createDocument('<html><body>' . $body . '</body></html>');
    }

    private function getContent(Dompdf $document): string
    {
        return implode("\n", array_column($document->getCanvas()->get_cpdf()->objects, 'c'));
    }
}
