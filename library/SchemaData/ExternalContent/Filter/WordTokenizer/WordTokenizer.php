<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Filter\WordTokenizer;

/**
 * Splits text into words consisting of letters, numbers and combining marks.
 */
class WordTokenizer
{
    public const WORD_CHARACTERS = '\p{L}\p{N}\p{M}';

    /**
     * Get the words in a string.
     *
     * @param string $text The text to split.
     * @return string[] The words.
     * @throws \InvalidArgumentException If the text is not valid UTF-8.
     */
    public function tokenize(string $text): array
    {
        $result = preg_match_all('/[' . self::WORD_CHARACTERS . ']+/u', $text, $matches);
        if ($result === false) {
            throw new \InvalidArgumentException('Filter query must be valid UTF-8.');
        }

        return $matches[0];
    }
}
