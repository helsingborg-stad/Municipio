<?php

namespace Municipio\Api\Pdf;

use Dompdf\Adapter\CPDF;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Frame;
use DOMElement;
use Municipio\Helper\Image;
use Municipio\Api\Pdf\PdfHelper as PDFHelper;
use Municipio\Helper\FileConverters\FileConverterInterface;
use WpService\Contracts\WpHttpValidateUrl;

/**
 * Class CreatePdf
*/
class CreatePdf
{
    private PdfHelperInterface $pdfHelper;
    private FileConverterInterface $woffHelper;
    private WpHttpValidateUrl $wpService;

    /**
     * CreatePdf construct
     *
     * @param PdfHelperInterface $pdfHelper PdfHelper instance.
     * @param FileConverterInterface $woffHelper FileConverter instance.
     * @param WpHttpValidateUrl $wpService WpService instance.
    */
    public function __construct(PdfHelperInterface $pdfHelper, FileConverterInterface $woffHelper, WpHttpValidateUrl $wpService)
    {
        $this->pdfHelper  = $pdfHelper;
        $this->woffHelper = $woffHelper;
        $this->wpService  = $wpService;
    }

    /**
     * Renders a PDF view for the specified posts and cover information.
     *
     * @param array|false $sortedPostsArray     Array of posts or false if not available.
     * @param array|false $cover     Cover information or false if not available.
     * @param string      $fileName  Name of the PDF file.
     */
    public function getHtmlFromView($sortedPostsArray = false, $cover = false): string
    {
        $styles = $this->pdfHelper->getThemeMods();
        $fonts  = $this->pdfHelper->getFonts($styles, $this->woffHelper);
        $lang   = $this->getLang();
        if (!empty($sortedPostsArray) && is_array($sortedPostsArray) && reset($sortedPostsArray)) {
            $html = render_blade_view('partials.content.pdf.layout', [
                'sortedPostsArray'   => $sortedPostsArray,
                'styles'             => $styles,
                'cover'              => $cover,
                'fonts'              => $fonts,
                'lang'               => $lang,
                'hasMoreThanOnePost' => count($sortedPostsArray) > 1 || count(reset($sortedPostsArray)) > 1
            ]);

            $html = $this->replaceHtmlFromRegex([ '/<script\b[^>]*>.*?<\/script\s*>/is', ], $html);

            if (!extension_loaded('gd')) {
                $html = $this->replaceHtmlFromRegex([ '/<img(?![^>]*?\.jp(e)?g)[^>]*>/s', ], $html);
            }

            return $html;
        }

        return "";
    }

    /**
     * Retrieves language-related information.
     *
     * @return array Language-related information.
     */
    private function getLang(): array
    {
        $lang = [
            'generatedPdf'    => __('Generated PDF', 'municipio'),
            'tableOfContents' => __('Table of Contents', 'municipio'),
        ];
        return $lang;
    }

    /**
     * Replaces HTML content based on regular expressions.
     *
     * @param array  $patterns Array of regular expression patterns.
     * @param string $html     HTML content.
     *
     * @return string Modified HTML content.
     */
    private function replaceHtmlFromRegex(array $patterns, string $html = '')
    {
        if (isset($patterns) && is_array($patterns)) {
            foreach ($patterns as $pattern) {
                $html = preg_replace($pattern, '', $html);
            }
        }

        return $html;
    }

    /**
     * Renders a PDF from the provided HTML content.
     *
     * @param string $html     HTML content.
     * @param string $fileName Name of the PDF file.
     */
    public function renderPdf(string $html, string $fileName = 'print')
    {
        $this->createDocument($html)->stream($fileName, ['Attachment' => 0]);
    }

    /**
     * Creates a rendered PDF document from the provided HTML content.
     *
     * @param string $html HTML content.
     */
    public function createDocument(string $html): Dompdf
    {
        $dompdf = new Dompdf([
            'isRemoteEnabled'      => true,
            // Must stay disabled. The HTML contains editor content, which would otherwise be able to execute PHP.
            'isPhpEnabled'         => false,
            'isHtml5ParserEnabled' => true,
        ]);

        $this->blockInternalUrls($dompdf);
        $this->addTableOfContentsPageNumbers($dompdf);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf;
    }

    /**
     * Prevents content from making the server fetch images, styles and fonts from internal addresses.
     *
     * @param Dompdf $dompdf The document to restrict.
     */
    private function blockInternalUrls(Dompdf $dompdf): void
    {
        $rule = fn(string $url): array => $this->wpService->wpHttpValidateUrl($url) !== false
            ? [true, null]
            : [false, 'The URL is not allowed.'];

        $dompdf->getOptions()
            ->addAllowedProtocol('http://', $rule)
            ->addAllowedProtocol('https://', $rule);
    }

    /**
     * Replaces the %%CH{n}%% placeholders in the table of contents with the page number
     * that the element with the matching data-pdf-chapter attribute starts on.
     *
     * @param Dompdf $dompdf The document to add page numbers to.
     */
    private function addTableOfContentsPageNumbers(Dompdf $dompdf): void
    {
        $pageNumbers = [];

        $dompdf->setCallbacks([
            [
                'event' => 'begin_frame',
                'f'     => static function (Frame $frame, Canvas $canvas) use (&$pageNumbers): void {
                    $node = $frame->get_node();

                    if (!$node instanceof DOMElement || !$node->hasAttribute('data-pdf-chapter')) {
                        return;
                    }

                    // An element spanning several pages is rendered once per page, only the first is of interest.
                    $placeholder                 = '%%CH' . $node->getAttribute('data-pdf-chapter') . '%%';
                    $pageNumbers[$placeholder] ??= (string) $canvas->get_page_number();
                },
            ],
            [
                'event' => 'end_document',
                'f'     => static function (int $pageNumber, int $pageCount, Canvas $canvas) use (&$pageNumbers): void {
                    if (empty($pageNumbers) || !$canvas instanceof CPDF) {
                        return;
                    }

                    $cpdf = $canvas->get_cpdf();

                    foreach ($cpdf->objects as $id => $object) {
                        if (isset($object['c'])) {
                            $cpdf->objects[$id]['c'] = strtr($object['c'], $pageNumbers);
                        }
                    }
                },
            ],
        ]);
    }
}
