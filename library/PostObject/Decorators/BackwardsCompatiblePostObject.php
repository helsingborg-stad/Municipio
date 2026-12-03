<?php

namespace Municipio\PostObject\Decorators;

use JsonSerializable;
use Municipio\PostObject\BackwardsCompatibility\LegacyPropertyAccessReporterInterface;
use Municipio\PostObject\PostObjectInterface;

/**
 * Backwards compatible PostObject.
 *
 * Serves the legacy (camelCased) post properties through magic access, so that
 * every read can be reported and migrated to PostObjectInterface methods.
 */
class BackwardsCompatiblePostObject extends AbstractPostObjectDecorator implements PostObjectInterface, JsonSerializable
{
    private array $assigned = [];

    /**
     * Constructor.
     */
    public function __construct(
        PostObjectInterface $postObject,
        private object $legacyPost,
        private LegacyPropertyAccessReporterInterface $legacyPropertyAccessReporter
    ) {
        parent::__construct($postObject);
    }

    /**
     * @inheritDoc
     */
    public function __get(string $name): mixed
    {
        if (array_key_exists($name, $this->assigned)) {
            return $this->assigned[$name];
        }

        if (isset($this->legacyPost->{$name})) {
            $this->legacyPropertyAccessReporter->report($name);
            return $this->legacyPost->{$name};
        }

        return $this->postObject->__get($name);
    }

    /**
     * Magic isset.
     */
    public function __isset(string $name): bool
    {
        return isset($this->assigned[$name]) || isset($this->legacyPost->{$name});
    }

    /**
     * Magic setter.
     */
    public function __set(string $name, mixed $value): void
    {
        $this->assigned[$name] = $value;
    }

    /**
     * Serialize to the legacy post shape, including values assigned at runtime.
     */
    public function jsonSerialize(): array
    {
        return array_merge(get_object_vars($this->legacyPost), $this->assigned);
    }
}
