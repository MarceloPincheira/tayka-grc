<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'username' => 'email',
    'lowercase_usernames' => true,
    'home' => '/',
    'redirects' => ['logout' => '/login'],
    'features' => [
        Features::twoFactorAuthentication(['confirm' => true, 'secret-length' => 32]),
    ],
];
