<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Place;

/**
 * Maps the place of an education event, as the event view does.
 */
class MapPlace implements EducationEventDataMapperInterface
{
    /**
     * @return array{url: ?string, address: ?string, lat: mixed, lng: mixed}|null
     */
    public function map(EducationEvent $educationEvent): ?array
    {
        $place = EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('location'), Place::class)[0] ?? null;

        if ($place === null) {
            return null;
        }

        $name = is_string($place->getProperty('name')) ? $place->getProperty('name') : '';
        $address = is_string($place->getProperty('address')) ? $place->getProperty('address') : '';

        if ($name === '' && $address === '') {
            return null;
        }

        return [
            'url' => $address === '' ? null : 'https://www.google.com/maps/search/?api=1&query=' . urlencode(implode(', ', array_filter([$name, $address]))),
            'address' => implode('<br>', array_filter([htmlspecialchars($name, ENT_QUOTES), htmlspecialchars($address, ENT_QUOTES)])),
            'lat' => $place->getProperty('latitude'),
            'lng' => $place->getProperty('longitude'),
        ];
    }
}
