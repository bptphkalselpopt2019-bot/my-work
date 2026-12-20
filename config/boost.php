<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Laravel Boost
    |--------------------------------------------------------------------------
    |
    | Boost registers an unauthenticated, CSRF-exempt browser-log endpoint.
    | Keep it disabled outside an isolated local environment.
    |
    */

    'enabled' => env('BOOST_ENABLED', env('APP_ENV', 'production') === 'local'),

];
