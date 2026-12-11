<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\controller\secure;

use Closure;

class CookieStrategy implements CookieStrategyInterface
{
    /** The value set during this request, which the browser sends back only on the next one. */
    private ?string $valueSetInRequest = null;

    /** @var array<string, mixed> */
    private array $requestCookies;

    /** @var Closure(string, string, array<string, mixed>): bool */
    private Closure $sendCookie;

    /**
     * @param array<string, mixed>|null $requestCookies The cookies the browser sent. Defaults to $_COOKIE.
     * @param (Closure(string, string, array<string, mixed>): bool)|null $sendCookie Sends the Set-Cookie header. Defaults to setcookie().
     */
    public function __construct(?array $requestCookies = null, ?Closure $sendCookie = null)
    {
        $this->requestCookies = $requestCookies ?? $_COOKIE;
        $this->sendCookie = $sendCookie ?? setcookie(...);
    }

    public function setCookie(string $value, SecureMunicipioAuthConfigInterface $config): void
    {
        ($this->sendCookie)($config->getCookieName(), $value, [
            'expires' => time() + $config->expires(),
            'path' => '/',
            'secure' => true,
            'samesite' => 'Lax',
            'httponly' => true,
        ]);

        $this->valueSetInRequest = $value;
    }

    public function getCookie(SecureMunicipioAuthConfigInterface $config): ?string
    {
        if ($this->valueSetInRequest !== null) {
            return $this->valueSetInRequest !== '' ? $this->valueSetInRequest : null;
        }

        $value = $this->requestCookies[$config->getCookieName()] ?? '';

        return is_string($value) && $value !== '' ? stripslashes($value) : null;
    }
}
