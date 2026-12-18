<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Helper\EnsureArrayOf\EnsureArrayOf;
use Municipio\Schema\BaseType;
use Municipio\Schema\EducationEvent;
use Municipio\Schema\Offer;
use WpService\Contracts\_x;

/**
 * Maps the price card: one row per price, the price info, and whether the
 * offering is free of charge. Price info without a price, e.g. "Price on
 * request", is shown on its own.
 *
 * Unlike the event price list, the name of a price is optional, since an
 * offering with one price usually has none. Both PriceSpecification and
 * UnitPriceSpecification (which carries unitText) are read. Offers with
 * availabilityEnds are registration deadlines, so their description is not
 * taken as price info.
 */
class MapPriceList implements EducationEventDataMapperInterface
{
    private const PRICE_TYPES = ['PriceSpecification', 'UnitPriceSpecification'];

    private PriceFormatter $priceFormatter;

    public function __construct(_x $wpService)
    {
        $this->priceFormatter = new PriceFormatter($wpService);
    }

    /**
     * @return array{isFree: bool, items: array<array{name: string, price: string}>, description: ?string}|null Null when there is neither a price, free of charge nor price info.
     */
    public function map(EducationEvent $educationEvent): ?array
    {
        $offers = EnsureArrayOf::ensureArrayOf($educationEvent->getProperty('offers'), Offer::class);
        $items = array_merge([], ...array_map($this->getItems(...), $offers));
        $isFree = $items === [] && $educationEvent->getProperty('isAccessibleForFree') === true;

        $priceOffers = array_filter($offers, static fn(Offer $offer) => $offer->getProperty('availabilityEnds') === null);
        $descriptions = Strings::nonEmptyList(array_map(static fn(Offer $offer) => $offer->getProperty('description'), $priceOffers));
        $description = $descriptions[0] ?? null;

        if (!$isFree && $items === [] && $description === null) {
            return null;
        }

        return ['isFree' => $isFree, 'items' => $items, 'description' => $description];
    }

    /**
     * @return array<array{name: string, price: string}>
     */
    private function getItems(Offer $offer): array
    {
        $items = [];

        foreach (EnsureArrayOf::ensureArrayOf($offer->getProperty('priceSpecification'), BaseType::class) as $spec) {
            $price = in_array($spec->getType(), self::PRICE_TYPES, true) ? $this->priceFormatter->format($spec) : null;

            if ($price !== null) {
                $name = Strings::nonEmpty($spec->getProperty('name')) ?? Strings::nonEmpty($offer->getProperty('name')) ?? '';
                $items[] = ['name' => $name, 'price' => $price];
            }
        }

        return $items;
    }
}
