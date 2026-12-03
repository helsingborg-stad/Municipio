<?php

namespace Municipio\PostObject\Decorators;

use ComponentLibrary\Integrations\Image\ImageInterface;
use Municipio\PostObject\Icon\IconInterface;
use Municipio\PostObject\PostObjectInterface;
use Municipio\Schema\BaseType;

/**
 * AbstractPostObjectDecorator class.
 */
abstract class AbstractPostObjectDecorator implements PostObjectInterface
{
    protected PostObjectInterface $postObject;

    /**
     * AbstractPostObjectDecorator constructor.
     *
     * @param PostObjectInterface $postObject The post object to decorate.
     */
    public function __construct(PostObjectInterface $postObject)
    {
        $this->postObject = $postObject;
    }

    /**
     * @inheritDoc
     */
    public function __get(string $name): mixed
    {
        return $this->postObject->__get($name);
    }

    /**
     * Whether the decorated post object has a property, so that isset() and empty() work through decorators.
     *
     * @mago-expect lint:no-isset
     */
    public function __isset(string $name): bool
    {
        return isset($this->postObject->{$name});
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->postObject->getId();
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->postObject->getTitle();
    }

    /**
     * @inheritDoc
     */
    public function getContent(): string
    {
        return $this->postObject->getContent();
    }

    /**
     * @inheritDoc
     */
    public function getExcerpt(): string
    {
        return $this->postObject->getExcerpt();
    }

    /**
     * @inheritDoc
     */
    public function getContentHeadings(): array
    {
        return $this->postObject->getContentHeadings();
    }

    /**
     * @inheritDoc
     */
    public function getPermalink(): string
    {
        return $this->postObject->getPermalink();
    }

    /**
     * @inheritDoc
     */
    public function getCommentCount(): int
    {
        return $this->postObject->getCommentCount();
    }

    /**
     * @inheritDoc
     */
    public function getPostType(): string
    {
        return $this->postObject->getPostType();
    }

    /**
     * @inheritDoc
     */
    public function getBlogId(): int
    {
        return $this->postObject->getBlogId();
    }

    /**
     * @inheritDoc
     */
    public function getIcon(): ?IconInterface
    {
        return $this->postObject->getIcon();
    }

    /**
     * @inheritDoc
     */
    public function getPublishedTime(bool $gmt = false): int
    {
        return $this->postObject->getPublishedTime($gmt);
    }

    /**
     * @inheritDoc
     */
    public function getModifiedTime(bool $gmt = false): int
    {
        return $this->postObject->getModifiedTime($gmt);
    }

    /**
     * @inheritDoc
     */
    public function getArchiveDateTimestamp(): ?int
    {
        return $this->postObject->getArchiveDateTimestamp();
    }

    /**
     * @inheritDoc
     */
    public function getArchiveDateFormat(): string
    {
        return $this->postObject->getArchiveDateFormat();
    }

    /**
     * @inheritDoc
     */
    public function getSchemaProperty(string $property): mixed
    {
        return $this->postObject->getSchemaProperty($property);
    }

    /**
     * @inheritDoc
     */
    public function getSchema(): BaseType
    {
        return $this->postObject->getSchema();
    }

    /**
     * @inheritDoc
     */
    public function getTerms(array $taxonomies): array
    {
        return $this->postObject->getTerms($taxonomies);
    }

    /**
     * @inheritDoc
     */
    public function getImage(?int $width = null, ?int $height = null): ?ImageInterface
    {
        return $this->postObject->getImage($width, $height);
    }


    /**
     * Magic method caller.
     *
     * Delegate method calls to the underlying post object if the method doesn't exist on this class.
     *
     * @param string $name
     * @param array $arguments
     * @return mixed
     */
    public function __call(string $name, array $arguments): mixed
    {
        if (method_exists($this->postObject, $name)) {
            return $this->postObject->{$name}(...$arguments);
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        throw new \BadMethodCallException("Method {$name} does not exist on " . static::class . " or its decorated objects");
    }
}
