<?php

declare(strict_types=1);

namespace Municipio\Controller\SingularEducationEvent\Mappers;

/**
 * Checks link targets from schema properties, which come from other systems.
 */
class Urls
{
    /**
     * The value if it is an http(s) URL or a mailto: link with a valid address, else null.
     */
    public static function sanitize(mixed $url): ?string
    {
        if (!is_string($url)) {
            return null;
        }

        if (str_starts_with($url, 'mailto:')) {
            return filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL) ? $url : null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
