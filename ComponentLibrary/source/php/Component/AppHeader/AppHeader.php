<?php

namespace ComponentLibrary\Component\AppHeader;

/**
 * The bar at the top of a site shown as an app: [back button + before slot] title [after slot].
 */
class AppHeader extends \ComponentLibrary\Component\BaseController
{
    private const COLORS = ['primary', 'secondary'];

    public function init()
    {
        $color = in_array($this->data['color'] ?? '', self::COLORS, true) ? $this->data['color'] : 'secondary';
        $level = (int) ($this->data['titleHeadingLevel'] ?? 0);

        $this->data['classList'][]     = $this->getBaseClass($color, true);
        $this->data['beforeHasData']   = $this->slotHasData('before');
        $this->data['afterHasData']    = $this->slotHasData('after');
        $this->data['hasBackButton']   = trim((string) ($this->data['backHref'] ?? '')) !== '';
        $this->data['titleAttributes'] = $level >= 1 && $level <= 6 ? ['role' => 'heading', 'aria-level' => (string) $level] : [];
    }
}
