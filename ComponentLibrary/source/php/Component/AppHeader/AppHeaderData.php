<?php

declare(strict_types=1);

namespace ComponentLibrary\Component\AppHeader;

/**
 * Typed input contract for the AppHeader component: [back button + before] title [after].
 *
 * Named slots for actions, rendered with @button (style basic):
 * - "before": actions before the title, after the back button.
 * - "after": actions after the title (e.g. share, filter).
 *
 * titleHeadingLevel: 0 by default. 1–6 when the title is the page's heading: the title is then a heading for
 * assistive technology (role heading, aria-level), and looks the same as on other pages.
 */
final class AppHeaderData
{
    public function __construct(
        public string $title = '',
        public string $backHref = '',
        public string $backLabel = 'Back',
        public string $color = 'secondary',
        public string $componentElement = 'header',
        public int $titleHeadingLevel = 0,
    ) {}
}
