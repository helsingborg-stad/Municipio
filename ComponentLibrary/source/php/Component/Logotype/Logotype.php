<?php

namespace ComponentLibrary\Component\Logotype;

use ComponentLibrary\Traits\ResolvesAspectRatio;

class Logotype extends \ComponentLibrary\Component\BaseController
{
    use ResolvesAspectRatio;

    public function init()
    {
        //Extract array for eazy access (fetch only)
        extract($this->data);

        //Add placeholder class
        if (!$src) {
            $this->data['classList'][] = $this->getBaseClass() . '--is-placeholder';
        }

        //Inherit the alt text
        if (!$alt && $caption) {
            $this->data['alt'] = $this->data['caption'];
        }

        // Prepare image logotypes for the design center's masking control.
        if (is_string($src) && $src !== '') {
            if (!isset($this->data['attributeList']) || !is_array($this->data['attributeList'])) {
                $this->data['attributeList'] = [];
            }

            $this->data['attributeList']['data-logotype-maskable'] = 'true';
            $this->data['attributeList']['data-logotype-maskable-src'] = $src;

            $existingStyle = (string) ($this->data['attributeList']['style'] ?? '');
            if (strpos($existingStyle, '--c-logotype--mask-image') === false) {
                $escapedSrc = str_replace(['\\', '"', "\n", "\r", "\f"], ['\\\\', '\\"', '\\a ', '\\d ', '\\c '], $src);
                $maskImageStyle = '--c-logotype--mask-image: url("' . $escapedSrc . '");';
                $this->data['attributeList']['style'] = trim($existingStyle . ' ' . $maskImageStyle);
            }

            if (empty($maskable)) {
                $this->data['attributeList']['style'] = trim(($this->data['attributeList']['style'] ?? $existingStyle) . ' --c-logotype--mask-default: 0;');
            }

            $this->data['classList'][] = $this->getBaseClass() . '--is-maskable';
        }

        // Apply aspect-ratio style when a valid aspectRatio is provided
        $this->applyAspectRatioStyle($aspectRatio ?? null);
    }

}
