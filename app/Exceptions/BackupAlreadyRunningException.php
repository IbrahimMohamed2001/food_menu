<?php

namespace App\Exceptions;

use RuntimeException;

class BackupAlreadyRunningException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Another backup is running. Try again when it has finished.');
    }
}
