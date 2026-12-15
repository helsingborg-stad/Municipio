<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

use Municipio\Schema\BaseType;
use WpService\Contracts\_x;

/**
 * Formats a price specification as e.g. "1 200 kr" or "20 kr per elev".
 */
class PriceFormatter
{
    public function __construct(
        private _x $wpService,
    ) {}

    /**
     * The formatted price, or null if the specification has no numeric price.
     */
    public function format(BaseType $spec): ?string
    {
        $price = $spec->getProperty('price');

        if (!is_numeric($price)) {
            return null;
        }

        $amount = (float) $price;
        $currency = Strings::nonEmpty($spec->getProperty('priceCurrency')) ?? 'SEK';
        $formatted = number_format($amount, floor($amount) === $amount ? 0 : 2, ',', ' ') . ' ' . ($currency === 'SEK' ? 'kr' : $currency);
        $unit = Strings::nonEmpty($spec->getProperty('unitText'));

        return $unit === null ? $formatted : sprintf($this->wpService->_x('%1$s %2$s', 'EducationEvent price and unit, e.g. 20 kr per student', 'municipio'), $formatted, $unit);
    }
}
