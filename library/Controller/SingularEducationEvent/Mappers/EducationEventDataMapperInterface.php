<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\EducationEvent;

/**
 * Maps data from an EducationEvent for the singular view.
 */
interface EducationEventDataMapperInterface
{
    /**
     * Map data from the education event.
     */
    public function map(EducationEvent $educationEvent): mixed;
}
