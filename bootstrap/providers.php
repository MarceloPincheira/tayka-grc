<?php

use App\Providers\AppServiceProvider;
use App\Providers\IdentityServiceProvider;
use App\Providers\McpServiceProvider;

return [
    AppServiceProvider::class,
    McpServiceProvider::class,
    IdentityServiceProvider::class,
];
