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
    | Administrators are warned once the server's disk is this full, so they
    | delete old backups in time. A backup that would leave less free space
    | than the minimum is skipped: a full disk stops the database from saving
    | orders. The warning level becomes a setting in M11.
    |
    */

    'disk_warning_percent' => 80,

    'minimum_free_percent' => 5,

];
