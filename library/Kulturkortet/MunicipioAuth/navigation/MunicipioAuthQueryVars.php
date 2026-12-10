<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\navigation;

/** The query parameters of the login flow that any provider uses. */
final class MunicipioAuthQueryVars
{
    public const ACTION = 'action';
    public const LOGIN = 'login';
    public const LOGOUT = 'logout';
}
