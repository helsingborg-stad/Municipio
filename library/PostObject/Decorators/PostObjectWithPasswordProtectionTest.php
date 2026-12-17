<?php

declare(strict_types=1);

namespace Municipio\PostObject\Decorators;

use Municipio\PostObject\PostObjectInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class PostObjectWithPasswordProtectionTest extends TestCase
{
    #[TestDox('returns the password form as content when a password is required')]
    public function testReturnsPasswordFormAsContentWhenPasswordIsRequired()
    {
        $wpService = $this->getWpService(passwordRequired: true);

        $content = (new PostObjectWithPasswordProtection($this->getPostObject(id: 5), $wpService))->getContent();

        static::assertSame('<form>password</form>', $content);
        static::assertSame([5], $wpService->methodCalls['postPasswordRequired'][0]);
        static::assertSame([5], $wpService->methodCalls['getThePasswordForm'][0]);
    }

    #[TestDox('returns the protected post notice as excerpt when a password is required')]
    public function testReturnsProtectedNoticeAsExcerptWhenPasswordIsRequired()
    {
        $wpService = $this->getWpService(passwordRequired: true);

        $excerpt = (new PostObjectWithPasswordProtection($this->getPostObject(), $wpService))->getExcerpt();

        static::assertSame('There is no excerpt because this is a protected post.', $excerpt);
    }

    #[TestDox('returns the content and excerpt of the post when no password is required')]
    public function testReturnsContentAndExcerptWhenNoPasswordIsRequired()
    {
        $decorator = new PostObjectWithPasswordProtection($this->getPostObject(), $this->getWpService(passwordRequired: false));

        static::assertSame('secret content', $decorator->getContent());
        static::assertSame('secret excerpt', $decorator->getExcerpt());
    }

    private function getWpService(bool $passwordRequired): FakeWpService
    {
        return new FakeWpService([
            'postPasswordRequired' => static fn() => $passwordRequired,
            'getThePasswordForm'   => static fn() => '<form>password</form>',
            '__'                   => static fn(string $text) => $text,
        ]);
    }

    private function getPostObject(int $id = 1): PostObjectInterface
    {
        $postObject = $this->createStub(PostObjectInterface::class);
        $postObject->method('getId')->willReturn($id);
        $postObject->method('getContent')->willReturn('secret content');
        $postObject->method('getExcerpt')->willReturn('secret excerpt');

        return $postObject;
    }
}
