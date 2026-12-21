<?php

namespace ComponentLibrary\Component\Option;

/**
 * Class Option
 * @package ComponentLibrary\Component\Option
 */
class Option extends \ComponentLibrary\Component\BaseController
{
    public function init()
    {
        //Extract array for eazy access (fetch only)
        extract($this->data);

        $id = $this->data['id'] = $this->sanitizeIdAttribute(!empty($this->data['id']) ? $this->data['id'] : uniqid());

        $this->data['asideSlotHasData'] = $this->slotHasData('aside');
        $this->data['descriptionSlotHasData'] = $this->slotHasData('description');

        if (!empty($name)) {
            $this->data['attributeList']['name'] = $name;
        } else if (!empty($this->data['attributeList']['name'])) {
        } else {
            $this->data['attributeList']['name'] = $label;
        }

        if (!empty($required)) {
            $this->data['attributeList']['required'] = true;
        }

        $this->data['classList'][] = $this->getBaseClass($type, true);

        $this->data['size'] = $this->getNormalizedSize($size);

        $this->data['classList'][] = $this->getBaseClass($size, true);

        if ($bordered) {
            $this->data['classList'][] = $this->getBaseClass('bordered', true);
        }

        if ($filled) {
            $this->data['classList'][] = $this->getBaseClass('filled', true);
        }

        if (empty($value) && !empty($this->data['attributeList']['value'])) {
            $this->data['value'] = $this->data['attributeList']['value'];
        }
    }

    private function getNormalizedSize(string $size)
    {
        if (!in_array($size, ['sm', 'md', 'lg'], true)) {
            $size = 'md';
        }

        return $size;
    }
}
