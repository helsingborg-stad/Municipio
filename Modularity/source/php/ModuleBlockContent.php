<?php

declare(strict_types=1);

namespace Modularity;

/** The persisted block tree for reusable modules. */
final class ModuleBlockContent
{
    public const TEXT_BLOCKS = ['core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/freeform'];

    public static function blockName(string $type): string
    {
        return $type === 'mod-posts-list' ? 'municipio/posts-list-block' : 'acf/' . $type;
    }

    public static function usesAcf(string $type): bool
    {
        return str_starts_with(self::blockName($type), 'acf/');
    }

    public static function matches(string $type, array $blocks): bool
    {
        if (count($blocks) !== 1 || $blocks[0]['blockName'] !== self::blockName($type) || trim($blocks[0]['innerHTML']) !== '') {
            return false;
        }

        $children = $blocks[0]['innerBlocks'];
        return !$children || ($type === 'mod-text' && self::validTextChildren($children));
    }

    private static function validTextChildren(array $children): bool
    {
        foreach ($children as $child) {
            if (!in_array($child['blockName'], self::TEXT_BLOCKS, true) || !self::validTextChildren($child['innerBlocks'])) {
                return false;
            }
        }
        return true;
    }

    public static function forRender(string $type, string $content): ?array
    {
        $blocks = parse_blocks(trim($content));
        if (self::matches($type, $blocks)) {
            return $blocks[0];
        }

        // Version 75 runs in batches. Use the same block tree while a post awaits its batch.
        $converted = self::upgrade($type, $content);
        return $converted === null ? null : parse_blocks($converted)[0];
    }

    /**
     * Used by Municipio version 75 and by posts awaiting conversion.
     * Null means we cannot convert the body without risking data loss.
     */
    public static function upgrade(string $type, string $content): ?string
    {
        $name = self::blockName($type);
        $body = trim($content);
        if ($body !== '' && has_blocks($body)) {
            $blocks = parse_blocks($body);
            if (self::matches($type, $blocks)) {
                return $content;
            }
            $children = array_filter($blocks, static fn($block) =>
                $block['blockName'] !== null || trim($block['innerHTML']) !== ''
            );
            if ($type !== 'mod-text' || !self::validTextChildren($children)) {
                return null;
            }
        } elseif ($body !== '') {
            if ($type !== 'mod-text') {
                return null;
            }
            $body = self::classicText($content);
        }

        $attributes = self::usesAcf($type) ? ['name' => $name, 'mode' => 'preview'] : [];
        return get_comment_delimited_block_content($name, $attributes, $body);
    }

    private static function classicText(string $content): string
    {
        $body = trim($content);
        // Keep only simple RichText markup in paragraphs. A Classic block retains
        // unsupported elements, shortcodes and multiline HTML without rewriting it.
        $paragraphs = preg_split('/(?:\r?\n){2,}/', $body);
        $blocks = [];
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if (preg_match('~^<p>(.*)</p>$~s', $paragraph, $match)) {
                $paragraph = $match[1];
            }
            if ($paragraph === '' || strpbrk($paragraph, "[\r\n") !== false
                || preg_match('~<(?!/?(?:strong|em|a)(?:\s|>))~i', $paragraph)
                || preg_match('~^https?://\S+$~i', $paragraph)) {
                return get_comment_delimited_block_content('core/freeform', [], $content);
            }
            $blocks[] = get_comment_delimited_block_content('core/paragraph', [], '<p>' . $paragraph . '</p>');
        }

        return implode("\n\n", $blocks);
    }
}
