<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\BaseType;
use Municipio\Schema\DefinedTerm;
use Municipio\Schema\EducationEvent;

/**
 * Reads the keywords of an education event, grouped by the name of their
 * defined term set (the taxonomy they come from).
 */
class Keywords
{
    /**
     * @return array<string, string[]>
     */
    public static function bySet(EducationEvent $educationEvent): array
    {
        $bySet = [];

        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('keywords'), DefinedTerm::class) as $term) {
            $name = Strings::nonEmpty($term->getProperty('name'));
            $set = self::getTermSetName($term->getProperty('inDefinedTermSet'));

            if ($name !== null && $set !== null) {
                $bySet[$set][] = $name;
            }
        }

        return $bySet;
    }

    /**
     * The name of a defined term set, given as a schema object, an array or a string.
     */
    private static function getTermSetName(mixed $set): ?string
    {
        if ($set instanceof BaseType) {
            return Strings::nonEmpty($set->getProperty('name'));
        }

        return Strings::nonEmpty(is_array($set) ? $set['name'] ?? null : $set);
    }
}
