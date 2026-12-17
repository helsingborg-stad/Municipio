<?php

declare(strict_types=1);

namespace Municipio\PostObject\Decorators;

use Municipio\PostObject\PostObjectInterface;
use WpService\Contracts\__;
use WpService\Contracts\GetThePasswordForm;
use WpService\Contracts\PostPasswordRequired;

/**
 * Hides the content and excerpt of password protected posts until the password has been entered.
 */
class PostObjectWithPasswordProtection extends AbstractPostObjectDecorator implements PostObjectInterface
{
    /**
     * Constructor.
     */
    public function __construct(
        PostObjectInterface $postObject,
        private PostPasswordRequired&GetThePasswordForm&__ $wpService
    ) {
        parent::__construct($postObject);
    }

    /**
     * @inheritDoc
     */
    public function getContent(): string
    {
        if ($this->isPasswordRequired()) {
            return $this->wpService->getThePasswordForm($this->postObject->getId());
        }

        return $this->postObject->getContent();
    }

    /**
     * @inheritDoc
     */
    public function getExcerpt(): string
    {
        if ($this->isPasswordRequired()) {
            return $this->wpService->__('There is no excerpt because this is a protected post.');
        }

        return $this->postObject->getExcerpt();
    }

    /**
     * Whether the visitor has to enter a password to see the post.
     */
    private function isPasswordRequired(): bool
    {
        return $this->wpService->postPasswordRequired($this->postObject->getId());
    }
}
