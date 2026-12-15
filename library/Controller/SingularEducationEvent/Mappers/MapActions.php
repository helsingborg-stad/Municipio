<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\BaseType;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Offer;

/**
 * Maps the registration and online attendance links of an education event.
 *
 * The transform passes them on as potentialAction: a RegisterAction with the
 * registration link and info, and a JoinAction with the online link. The
 * action type is read from the class (RegisterAction, JoinAction) or from a
 * "type" property on a plain Action.
 */
class MapActions implements EducationEventDataMapperInterface
{
    /**
     * @return array{registrationUrl: ?string, registrationInfo: ?string, onlineUrl: ?string}
     */
    public function map(EducationEvent $educationEvent): array
    {
        $register = $this->findAction($educationEvent, 'RegisterAction');
        $join = $this->findAction($educationEvent, 'JoinAction');

        return [
            'registrationUrl' => $this->sanitizeUrl($register?->getProperty('url')) ?? $this->getFirstOfferUrl($educationEvent),
            'registrationInfo' => Strings::nonEmpty($register?->getProperty('description')),
            'onlineUrl' => $this->sanitizeUrl($join?->getProperty('url')),
        ];
    }

    private function findAction(EducationEvent $educationEvent, string $type): ?BaseType
    {
        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('potentialAction'), BaseType::class) as $action) {
            if ($action->getType() === $type || $action->getProperty('type') === $type) {
                return $action;
            }
        }

        return null;
    }

    private function getFirstOfferUrl(EducationEvent $educationEvent): ?string
    {
        foreach (EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('offers'), Offer::class) as $offer) {
            $url = $this->sanitizeUrl($offer->getProperty('url'));
            if ($url !== null) {
                return $url;
            }
        }

        return null;
    }

    private function sanitizeUrl(mixed $url): ?string
    {
        if (!is_string($url)) {
            return null;
        }

        if (str_starts_with($url, 'mailto:')) {
            return filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL) ? $url : null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
