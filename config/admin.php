<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin Token
    |--------------------------------------------------------------------------
    |
    | Shared secret that protects the destructive / maintenance endpoints
    | (clear-all, delete video, manual scrape). Leave it empty to disable
    | those endpoints entirely (they will answer 404).
    |
    | Send it as the "X-Admin-Token" header or a "?token=" query parameter.
    |
    */

    'token' => env('ADMIN_TOKEN', ''),

];
