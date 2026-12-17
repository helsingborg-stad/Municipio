<?php

namespace Municipio\SchemaData\SchemaPropertyValueSanitizer;

use WpService\Contracts\WpTimezone;
use WpService\Implementations\NativeWpService;

/**
 * This class implements the SchemaPropertyValueSanitizerInterface interface and is responsible for
 * sanitizing schema property values.
 */
class SchemaPropertyValueSanitizer implements SchemaPropertyValueSanitizerInterface
{
    /**
     * @param WpTimezone $wpService The site timezone provider.
     */
    public function __construct(private WpTimezone $wpService = new NativeWpService()) {}

    /**
     * @inheritDoc
     */
    public function sanitize(mixed $value, array $allowedTypes): mixed
    {
        $schemaPropSanitizer = new NullSanitizer();
        $schemaPropSanitizer = new StringSanitizer($schemaPropSanitizer);
        $schemaPropSanitizer = new BooleanSanitizer($schemaPropSanitizer);
        $schemaPropSanitizer = new NumberSanitizer($schemaPropSanitizer);
        $schemaPropSanitizer = new DateTimeSanitizer($schemaPropSanitizer, $this->wpService);
        $schemaPropSanitizer = new PlaceFromAcfGoogleMapsFieldSanitizer($schemaPropSanitizer);
        $schemaPropSanitizer = new GeoCoordinatesFromAcfGoogleMapsFieldSanitizer($schemaPropSanitizer);
        $schemaPropSanitizer = new ArrayOfImagesSanitizer($schemaPropSanitizer);

        return $schemaPropSanitizer->sanitize($value, $allowedTypes);
    }
}
