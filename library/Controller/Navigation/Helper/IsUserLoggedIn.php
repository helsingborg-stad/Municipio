<?php

namespace Municipio\Controller\Navigation\Helper;

use Municipio\Helper\WpService;

class IsUserLoggedIn
{
    private static ?bool $isUserLoggedIn = null;

    /**
     * Check if the user is logged in.
     *
     * This method checks if the user is logged in by utilizing the WordPress function `is_user_logged_in()`.
     *
     * @return bool True if the user is logged in, false otherwise.
     */
    public static function isUserLoggedIn(): bool
    {
        if (self::$isUserLoggedIn === null) {
            self::$isUserLoggedIn = WpService::get()->isUserLoggedIn();
        }

        return self::$isUserLoggedIn;
    }
}
