<?php

namespace ComponentLibrary\Component\AppFooter;

/**
 * The tab bar at the bottom of a site shown as an app: a horizontal Nav with the menu items.
 */
class AppFooter extends \ComponentLibrary\Component\BaseController
{
    private const COLORS = ['primary', 'secondary'];

    public function init()
    {
        $color = in_array($this->data['color'] ?? '', self::COLORS, true) ? $this->data['color'] : 'secondary';

        $this->data['classList'][] = $this->getBaseClass($color, true);

        if (!empty($this->data['iconOnly'])) {
            $this->data['classList'][] = $this->getBaseClass('icon-only', true);
        }

        $this->data['items'] = $this->prepareItems($this->data['items'] ?? [], !empty($this->data['iconOnly']));
        $this->data['attributeList']['aria-label'] = $this->data['ariaLabel'] ?? 'App navigation';
        $this->data['attributeList']['style'] = trim(($this->data['attributeList']['style'] ?? '') . ' --c-appfooter--items: ' . max(1, count($this->data['items'])) . ';');
    }

    /**
     * Menu items for the Nav component: items without a label or link are left out, an icon given as a
     * name becomes ['icon' => name], and the active tab's icon is filled. With icon only, the label is
     * kept for screen readers (u-sr__only).
     */
    public function prepareItems(array $items, bool $iconOnly = false): array
    {
        $result = [];

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['label']) || empty($item['href'])) {
                continue;
            }

            $icon = $item['icon'] ?? [];
            $icon = is_array($icon) ? $icon : ['icon' => (string) $icon];

            if (!empty($icon['icon'])) {
                $icon['size']   = $icon['size'] ?? 'lg';
                $icon['filled'] = !empty($item['active']);
            }

            $result[] = array_merge($item, [
                'label'  => $iconOnly
                    ? '<span class="u-sr__only">' . htmlspecialchars((string) $item['label'], ENT_QUOTES) . '</span>'
                    : (string) $item['label'],
                'icon'   => $icon,
                'active' => !empty($item['active']),
            ]);
        }

        return $result;
    }
}
