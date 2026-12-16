<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\EducationEvent;

/**
 * Maps the labels of an education event, e.g. "Digital" or "Limited number of places".
 */
class MapLabels implements EducationEventDataMapperInterface
{
    /**
     * @return string[]
     */
    public function map(EducationEvent $educationEvent): array
    {
        return Keywords::bySet($educationEvent)['label'] ?? [];
    }
}
