<?php

namespace App\Support\Backups;

/**
 * A problem with the backups that administrators should act on.
 *
 * The key names the occurrence, such as one failed backup, so a warning that was shown once is
 * not shown again in the same session, while a new failure is.
 */
final readonly class BackupWarning
{
    public function __construct(
        public string $key,
        public string $title,
        public string $body,
    ) {}
}
