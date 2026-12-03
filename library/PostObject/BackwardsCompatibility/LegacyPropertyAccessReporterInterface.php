<?php

declare(strict_types=1);

namespace Municipio\PostObject\BackwardsCompatibility;

/**
 * Reports reads of legacy properties on post objects.
 */
interface LegacyPropertyAccessReporterInterface
{
    /**
     * Report that a legacy property has been read.
     *
     * @param string $property The name of the legacy property.
     */
    public function report(string $property): void;
}
