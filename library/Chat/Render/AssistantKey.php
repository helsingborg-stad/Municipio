<?php

declare(strict_types=1);

namespace Municipio\Chat\Render;

/**
 * Builds a safe identifier for an assistant, used in HTML attribute names
 * (data-js-chat-{key}-*) and as the key in the data-js-chat-assistants JSON.
 *
 * Attribute names are not escaped when rendered, so the key must only ever
 * contain ASCII letters, digits and dashes. Non-ASCII attribute names (e.g.
 * "data-js-chat-väg-name") are dropped from the rendered markup, so anything
 * outside a-z0-9 is replaced with a dash.
 */
class AssistantKey
{
    public static function fromName(string $name): string
    {
        $key = strtolower($name);
        $key = preg_replace('/[^a-z0-9]+/', '-', $key) ?? '';
        $key = trim($key, '-');

        if ($key === '') {
            return 'assistant-' . substr(md5($name), 0, 8);
        }

        return $key;
    }

    public static function attributePrefix(string $name): string
    {
        return 'data-js-chat-' . self::fromName($name) . '-';
    }
}
