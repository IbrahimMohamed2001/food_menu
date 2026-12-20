<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nightly backup
    |--------------------------------------------------------------------------
    |
    | The time of the nightly backup, in the hotel's display time zone. It
    | becomes a setting in the admin panel in M11. Administrators are warned
    | when the backup failed, or had not run an hour after this time.
    |
    */

    'nightly_time' => env('BACKUP_NIGHTLY_TIME', '03:00'),

    /*
    |--------------------------------------------------------------------------
    | Disk space
    |--------------------------------------------------------------------------
    |
    | Administrators are warned once the server's disk is this full and has
    | less than this much free, so they delete old backups in time. A large
    | disk that is 80% full still has room for many backups. Both warning
    | levels become settings in M11.
    |
    | A backup that would leave less free space than the minimum is skipped,
    | because a full disk stops the database from saving orders. The minimum
    | stays fixed. Sizes are in gigabytes of 1024 MB, as the panel shows them.
    |
    */

    'disk_warning_percent' => 80,

    'disk_warning_free_gigabytes' => 10,

    'minimum_free_gigabytes' => 2,

];
