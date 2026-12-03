<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularPlace;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class PlaceViewSectionsTest extends TestCase
{
    private const VIEWS_PATH = __DIR__ . '/../../../views/v3/';

    #[TestDox('the Place view only fills sections that its grid template outputs')]
    public function testPlaceViewOnlyFillsSectionsTheGridTemplateOutputs(): void
    {
        $outputSections = array_merge(
            $this->getOutputSections('templates/grid.blade.php'),
            $this->getOutputSections('templates/sections/grid/layout.blade.php'),
        );

        static::assertSame(
            [],
            array_values(array_diff($this->getFilledSections('single-schema-place.blade.php'), $outputSections)),
        );
    }

    /**
     * The sections a view fills at its top level, outside other sections.
     *
     * @return string[]
     */
    private function getFilledSections(string $view): array
    {
        $sections = [];
        $depth    = 0;

        foreach ($this->getSectionDirectives($view) as [$directive, $name]) {
            if ($directive === 'yield') {
                continue;
            }

            if ($directive === 'section' && $depth === 0) {
                $sections[] = $name;
            }

            $depth += $directive === 'section' ? 1 : -1;
        }

        return $sections;
    }

    /**
     * The sections a template outputs: yielded ones and those defined and shown in place.
     *
     * @return string[]
     */
    private function getOutputSections(string $view): array
    {
        $sections = [];
        $open     = [];

        foreach ($this->getSectionDirectives($view) as [$directive, $name]) {
            match ($directive) {
                'yield'   => $sections[] = $name,
                'section' => $open[] = $name,
                'show'    => $sections[] = array_pop($open),
                default   => array_pop($open),
            };
        }

        return $sections;
    }

    /**
     * The section directives of a view in order, as [directive, section name] pairs.
     *
     * @return array<array{string, string}>
     */
    private function getSectionDirectives(string $view): array
    {
        preg_match_all(
            "/@(section|yield)\\(\\s*'([^']+)'\\s*\\)|@(stop|show|endsection|overwrite|append)\\b/",
            (string) file_get_contents(self::VIEWS_PATH . $view),
            $matches,
            PREG_SET_ORDER,
        );

        return array_map(
            static fn(array $match) => ($match[3] ?? '') !== '' ? [$match[3], ''] : [$match[1], $match[2]],
            $matches,
        );
    }
}
