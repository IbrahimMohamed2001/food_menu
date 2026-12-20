<?php

namespace App\Support\Backups;

/**
 * Reports the size and free space of the disk that holds a directory. In the installation package,
 * the backups volume, the database and the images share the server's disk.
 */
class DiskSpace
{
    /**
     * The panel shows sizes with Number::fileSize(), which counts a gigabyte as 1024 megabytes.
     */
    public const BYTES_PER_GIGABYTE = 1024 ** 3;

    public function totalBytes(string $directory): int
    {
        return (int) @disk_total_space($directory);
    }

    public function freeBytes(string $directory): int
    {
        return (int) @disk_free_space($directory);
    }

    /**
     * Get how full the disk is, from 0 to 100, or null when the disk cannot be measured.
     */
    public function usedPercent(string $directory): ?float
    {
        $totalBytes = $this->totalBytes($directory);

        if ($totalBytes <= 0) {
            return null;
        }

        return ($totalBytes - $this->freeBytes($directory)) / $totalBytes * 100;
    }
}
