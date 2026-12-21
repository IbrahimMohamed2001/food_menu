<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Minimum free space
    |--------------------------------------------------------------------------
    |
    | A backup that would leave less free space than this is skipped, because
    | a full disk stops the database from saving orders. It is the same on
    | every disk and stays fixed. The nightly time and the disk warning levels
    | are on the admin panel's Settings page (M11). Sizes are in gigabytes of
    | 1024 MB, as the panel shows them.
    |
    */

    'minimum_free_gigabytes' => 2,

];
