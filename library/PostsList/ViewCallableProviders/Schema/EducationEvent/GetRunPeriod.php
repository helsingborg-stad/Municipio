<?php

declare(strict_types=1);

namespace Municipio\PostsList\ViewCallableProviders\Schema\EducationEvent;

use Municipio\Controller\SingularEducationEvent\Mappers\MapRunPeriod;
use Municipio\Controller\SingularEducationEvent\Mappers\PeriodFormatter;
use Municipio\PostObject\PostObjectInterface;
use Municipio\PostsList\ViewCallableProviders\ViewCallableProviderInterface;
use Municipio\Schema\EducationEvent;
use WpService\Contracts\_x;
use WpService\Contracts\WpTimezone;

/**
 * Provides the run period of an education event without occasions, as shown on the education event view.
 */
class GetRunPeriod implements ViewCallableProviderInterface
{
    public function __construct(
        private WpTimezone&_x $wpService,
    ) {}

    /**
     * Get a callable that returns the formatted run period of an education event post, or null.
     */
    public function getCallable(): callable
    {
        return fn(PostObjectInterface $post): ?string => $this->getRunPeriod($post);
    }

    private function getRunPeriod(PostObjectInterface $post): ?string
    {
        $educationEvent = $post->getSchema();

        if (!$educationEvent instanceof EducationEvent) {
            return null;
        }

        $period = (new MapRunPeriod($this->wpService->wpTimezone()))->map($educationEvent);

        return (new PeriodFormatter($this->wpService))->format($period);
    }
}
