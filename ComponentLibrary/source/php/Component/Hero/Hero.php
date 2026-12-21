<?php

namespace ComponentLibrary\Component\Hero;

class Hero extends \ComponentLibrary\Component\BaseController
{
    public function init()
    {
        //Extract array for eazy access (fetch only)
        extract($this->data);

        $this->data['attributeList']['aria-label'] = $ariaLabel;
        $this->data['linkArgs'] = null;
        $this->data['buttonArgs'] = null;
        $this->data['buttons'] = [];

        if ($stretch) {
            $this->data['classList'][] = $this->getBaseClass() . '--stretch';
        }

        if ($video) {
            $this->data['classList'][] = $this->getBaseClass() . '--video';
        }

        if (!$video && $image) {
            $this->data['classList'][] = $this->getBaseClass() . '--image';
        }

        $this->data['classList'][] = $this->getBaseClass() . '--' . $heroView;

        //Create image style tag
        $this->data['imageStyle'] = [];
        $this->data['imageStyleString'] = '';

        //Add image to image styles
        if ($image) {
            $this->data['image'] = $image;
        }

        if ($video) {
            $this->data['videoUrl'] = $video;
        }

        //Ratio
        if ($size) {
            $this->data['classList'][] = $this->getBaseClass() . '--' . $size;
        }

        if (in_array($contentAlignmentVertical, ['top', 'center'])) {
            $this->data['classList'][] = $this->getBaseClass() . '--content-vertical__' . $contentAlignmentVertical;
        }

        if (in_array($contentAlignmentHorizontal, ['center', 'right'])) {
            $this->data['classList'][] = $this->getBaseClass() . '--content-horizontal__' . $contentAlignmentHorizontal;
        }

        if ($textAlignmentClass = $this->getTextAlignmentClass($textAlignment)) {
            $this->data['classList'][] = $textAlignmentClass;
        }

        if (isset($contentApplyRoundedCorners) && $contentApplyRoundedCorners === true) {
            $this->data['classList'][] = $this->getBaseClass() . '--apply-rounded-corners';
        }

        if (isset($contentApplyShadows) && $contentApplyShadows === true) {
            $this->data['classList'][] = $this->getBaseClass() . '--apply-shadows';
        }

        if ($contentBackground) {
            $this->data['classList'][] = $this->getBaseClass() . '--has-content-background-color';
        }

        //Overlay
        if (
            ($image || $video)
            && ($title || $paragraph || $byline || $meta)
            && $this->data['heroView'] !== 'callToActions'
        ) {
            $this->data['classList'][] = $this->getBaseClass() . '--overlay';
            $this->data['overlay'] = true;
        } else {
            $this->data['overlay'] = false;
        }

        if ($meta) {
            $this->data['meta'] = $meta;
            $this->data['classList'][] = $this->getBaseClass() . '--meta';
        }

        if ($animation) {
            $this->data['classList'][] = $this->getBaseClass() . '--' . $animation;
            $this->data['classList'][] = $this->getBaseClass() . '--has-animation';
            $this->data['hasAnimation'] = true;
        } else {
            $this->data['hasAnimation'] = false;
        }

        // Check if button args and only single button
        if (!empty($buttonArgs) && is_array($buttonArgs) && isset($buttonArgs['href'])) {
            if (!empty($buttonArgs['href']) && isset($buttonArgs['text']) && !empty($buttonArgs['text'])) {
                $this->data['buttonArgs'] = $buttonArgs;
            }

            if (!empty($buttonArgs['href']) && (!isset($buttonArgs['text']) || empty($buttonArgs['text']))) {
                $this->data['linkArgs'] = array(
                    'href' => $buttonArgs['href'],
                    'target' => $buttonArgs['target'] ?? $buttonArgs['attributeList']['target'] ?? '_top',
                    'classList' => ["{$this->getBaseClass()}__content--link"],
                );
            }
        } else {
            $this->data['buttons'] = $buttonArgs;
        }

        $this->data['customHeroData'] = $this->handleCustomDataFunc($heroView, $customHeroData);

        if ($customHeroData && array_key_exists('modifiers', $customHeroData)) {
            if (!is_array($customHeroData['modifiers'])) {
                trigger_error(
                    sprintf(
                        'customHeroData["modifiers"] should be an array.',
                        print_r($this, true),
                    ),
                    E_USER_WARNING,
                );
                return;
            }
            foreach ($customHeroData['modifiers'] as $modifier) {
                $this->data['classList'][] = $this->getBaseClass() . '--' . $modifier;


            }
        }

        $this->data['hasContent'] = $this->hasContent();
    }

    private function getTextAlignmentClass(string $textAlignment)
    {
        if (!in_array($textAlignment, ['center', 'right'])) {
            return false;
        }

        return $this->getBaseClass() . '--text-align__' . $textAlignment;
    }

    private function handleCustomDataFunc($heroView, $customHeroData)
    {
        if (method_exists($this, $heroView)) {
            return $this->$heroView($customHeroData);
        }

        return false;
    }

    private function twoColumn($customHeroData)
    {
        $data['contentSlotHasData'] = $this->slotHasData('content');

        return $data;
    }

    private function callToActions($customHeroData)
    {
        if (($customHeroData['mediaFirst'] ?? false) === true) {
            $this->data['classList'][] = $this->getBaseClass() . '--media-first';
        }

        return $customHeroData;
    }

    private function hasContent(): bool
    {
        $stringEmpty = fn($value): bool => empty(trim($value ?? ''));

        if (!$stringEmpty($this->data['meta']))
            return true;
        if (!$stringEmpty($this->data['title']))
            return true;
        if (!$stringEmpty($this->data['byline']))
            return true;
        if (!$stringEmpty($this->data['paragraph']))
            return true;
        if (!empty($this->data['buttonArgs']))
            return true;

        return false;
    }
}
