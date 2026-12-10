<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\controller\secure;

class CookieStrategy implements CookieStrategyInterface
{
    /** The value set during this request, which the browser sends back only on the next one. */
    private ?string $valueSetInRequest = null;

    public function setCookie(string $value, SecureMunicipioAuthConfigInterface $config): void
    {
        setcookie(
            $config->getCookieName(),
            $value,
            [
                'expires' => time() + $config->expires(),
                'path' => '/',
                'secure' => true,
                'samesite' => 'Lax',
                'httponly' => true,
            ],
        );

        $this->valueSetInRequest = $value;
    }

    public function getCookie(SecureMunicipioAuthConfigInterface $config): ?string
    {
        if ($this->valueSetInRequest !== null) {
            return $this->valueSetInRequest !== '' ? $this->valueSetInRequest : null;
        }

        return stripslashes($_COOKIE[$config->getCookieName()] ?? '') ?: null;
    }
}
