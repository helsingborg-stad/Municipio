<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Organization;

/**
 * Maps the organizers of an education event, as the event view does.
 */
class MapOrganizers implements EducationEventDataMapperInterface
{
    /**
     * @return array<array{name: string, email: ?string, telephone: ?string, url: ?string}>
     */
    public function map(EducationEvent $educationEvent): array
    {
        $organizers = [];

        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('organizer'), Organization::class) as $organization) {
            $name = Strings::nonEmpty($organization->getProperty('name'));

            if ($name !== null) {
                $organizers[] = [
                    'name' => $name,
                    'email' => Strings::nonEmpty($organization->getProperty('email')),
                    'telephone' => Strings::nonEmpty($organization->getProperty('telephone')),
                    'url' => Urls::sanitize($organization->getProperty('url')),
                ];
            }
        }

        return $organizers;
    }
}
