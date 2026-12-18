<?php

declare(strict_types=1);

namespace Municipio\Controller;

use DateTimeImmutable;
use DateTimeZone;
use Municipio\Controller\SingularEducationEvent\Mappers;
use Municipio\Schema\EducationEvent;

/**
 * Controller for posts with the EducationEvent schema type.
 *
 * Built like the event view, but on its own, as with ExhibitionEvent: the
 * event mappers only accept Event, which EducationEvent does not extend.
 */
class SingularEducationEvent extends Singular
{
    protected object $postMeta;
    public string $view = 'single-schema-education-event';

    /**
     * @inheritDoc
     */
    public function init()
    {
        parent::init();

        $this->populateLanguageObject();

        $educationEvent = $this->post->getSchema();

        if (!$educationEvent instanceof EducationEvent) {
            return;
        }

        $timezone = $this->wpService->wpTimezone();
        $occasions = (new Mappers\MapOccasions($timezone))->map($educationEvent);
        $actions = (new Mappers\MapActions())->map($educationEvent);
        $place = (new Mappers\MapPlace())->map($educationEvent);
        $priceList = (new Mappers\MapPriceList($this->wpService))->map($educationEvent);

        $this->data = array_merge($this->data, [
            'labels' => self::toListing((new Mappers\MapLabels())->map($educationEvent)),
            'facts' => self::toObjects((new Mappers\MapFacts($this->wpService))->map($educationEvent)),
            'occasions' => self::toObjects($occasions),
            'dateBadgeDate' => $this->getDateBadgeDate($occasions, $timezone),
            'registrationDeadlines' => self::toObjects((new Mappers\MapRegistrationDeadlines($timezone))->map($educationEvent)),
            'runPeriod' => $this->formatPeriod((new Mappers\MapRunPeriod($timezone))->map($educationEvent)),
            'bookingPeriod' => $this->formatPeriod((new Mappers\MapBookingPeriod($timezone))->map($educationEvent)),
            'registrationUrl' => $actions['registrationUrl'],
            'registrationInfo' => $actions['registrationInfo'],
            'onlineUrl' => $actions['onlineUrl'],
            'place' => $place === null ? null : (object) $place,
            'comesToYou' => $place === null && $actions['onlineUrl'] === null,
            'priceIsFree' => $priceList['isFree'] ?? false,
            'priceItems' => self::toListing(array_map(
                static fn(array $item) => ($item['name'] !== '' ? $item['name'] . ': ' : '') . $item['price'],
                $priceList['items'] ?? [],
            )),
            'priceDescription' => $priceList['description'] ?? null,
            'organizers' => self::toObjects((new Mappers\MapOrganizers())->map($educationEvent)),
            'eventIsInThePast' => (new Mappers\MapIsInThePast($timezone))->map($educationEvent),
            'registrationIsClosed' => (new Mappers\MapRegistrationIsClosed($timezone))->map($educationEvent),
            'readMoreUrl' => Mappers\Urls::sanitize($educationEvent->getProperty('url')),
        ]);
    }

    /**
     * Format a period as "from – until", "From from" or "Until until".
     *
     * @param array{from: ?string, until: ?string}|null $period
     */
    private function formatPeriod(?array $period): ?string
    {
        $from = $period['from'] ?? null;
        $until = $period['until'] ?? null;

        return match (true) {
            $from !== null && $until !== null => $from . ' – ' . $until,
            $from !== null => sprintf($this->wpService->_x('From %s', 'EducationEvent', 'municipio'), $from),
            $until !== null => sprintf($this->wpService->_x('Until %s', 'EducationEvent', 'municipio'), $until),
            default => null,
        };
    }

    /**
     * The date badge shows the next occasion, or the last one if all have passed.
     *
     * @param array<array{startDate: string}> $occasions
     */
    private function getDateBadgeDate(array $occasions, DateTimeZone $timezone): ?string
    {
        if ($occasions === []) {
            return null;
        }

        $now = (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i');

        foreach ($occasions as $occasion) {
            if ($occasion['startDate'] >= $now) {
                return $occasion['startDate'];
            }
        }

        return end($occasions)['startDate'];
    }

    /**
     * Rows as objects, since views read properties rather than array keys.
     *
     * @param array<array<string, mixed>> $rows
     * @return object[]
     */
    private static function toObjects(array $rows): array
    {
        return array_map(static fn(array $row) => (object) $row, $rows);
    }

    /**
     * Labels in the shape the listing component takes.
     *
     * @param string[] $labels
     * @return array<array{label: string}>
     */
    private static function toListing(array $labels): array
    {
        return array_map(static fn(string $label) => ['label' => $label], $labels);
    }

    /**
     * Populate the language object.
     */
    private function populateLanguageObject(): void
    {
        foreach ([
            'factsTitle' => $this->wpService->_x('Facts', 'EducationEvent', 'municipio'),
            'occasionsTitle' => $this->wpService->_x('Date & time', 'EducationEvent', 'municipio'),
            'placeTitle' => $this->wpService->_x('Place', 'EducationEvent', 'municipio'),
            'comesToYou' => $this->wpService->_x('We come to you', 'EducationEvent', 'municipio'),
            'directionsLabel' => $this->wpService->_x('Get directions', 'EducationEvent', 'municipio'),
            'onlineNotice' => $this->wpService->_x('The offering takes place online.', 'EducationEvent', 'municipio'),
            'onlineButton' => $this->wpService->_x('Go to the online session', 'EducationEvent', 'municipio'),
            'runPeriod' => $this->wpService->_x('Runs', 'EducationEvent', 'municipio'),
            'registrationTitle' => $this->wpService->_x('Registration', 'EducationEvent', 'municipio'),
            'registrationDeadline' => $this->wpService->_x('Last day to register', 'EducationEvent', 'municipio'),
            'bookingPeriod' => $this->wpService->_x('Bookable', 'EducationEvent', 'municipio'),
            'registrationButton' => $this->wpService->_x('Go to registration', 'EducationEvent', 'municipio'),
            'priceTitle' => $this->wpService->_x('Price', 'EducationEvent', 'municipio'),
            'freeOfCharge' => $this->wpService->_x('Free of charge', 'EducationEvent', 'municipio'),
            'linksTitle' => $this->wpService->_x('Links', 'EducationEvent', 'municipio'),
            'readMore' => $this->wpService->_x('Read more', 'EducationEvent', 'municipio'),
            'organizersTitle' => $this->wpService->_x('Organizers', 'EducationEvent', 'municipio'),
            'expiredEventNotice' => $this->wpService->_x('This offering has already taken place.', 'EducationEvent', 'municipio'),
        ] as $key => $value) {
            $this->data['lang']->$key = $value;
        }
    }
}
