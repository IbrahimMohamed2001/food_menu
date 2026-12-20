<?php

namespace App\Support\Backups;

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use JsonException;
use LogicException;

/**
 * Reads and writes the backups on the `backups` disk. The files are the only record of a backup:
 * nothing about backups is kept in the database, because restoring a backup replaces the database.
 *
 * A backup's ID starts with the UTC time it started, such as `20261220-010000-nightly`, so sorting
 * the IDs sorts the backups by time without opening their manifests.
 */
class BackupRepository
{
    /**
     * Backup IDs come from links and table selections, so anything else is refused before it can
     * reach the filesystem.
     */
    private const ID_PATTERN = '/^\d{8}-\d{6}-(nightly|update|manual)(-\d+)?$/';

    /**
     * A backup still marked as running after this long was interrupted, by a power cut for example.
     */
    private const RUNNING_TIMEOUT_MINUTES = 60;

    /**
     * Get the IDs of every backup, newest first.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return collect($this->disk()->files())
            ->filter(fn (string $file): bool => str_ends_with($file, '.json'))
            ->map(fn (string $file): string => basename($file, '.json'))
            ->filter(fn (string $id): bool => $this->isValidId($id))
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Backup>
     */
    public function all(): Collection
    {
        return $this->findMany($this->ids());
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Backup>
     */
    public function findMany(array $ids): Collection
    {
        return collect($ids)
            ->map(fn (string $id): ?Backup => $this->find($id))
            ->filter()
            ->values();
    }

    public function isValidId(string $id): bool
    {
        return preg_match(self::ID_PATTERN, $id) === 1;
    }

    public function find(string $id): ?Backup
    {
        if (! $this->isValidId($id) || ! $this->disk()->exists("{$id}.json")) {
            return null;
        }

        try {
            $backup = Backup::fromArray(json_decode((string) $this->disk()->get("{$id}.json"), true, flags: JSON_THROW_ON_ERROR));
        } catch (JsonException) {
            return null;
        }

        if ($backup->status === BackupStatus::Running && $backup->startedAt->lt(CarbonImmutable::now()->subMinutes(self::RUNNING_TIMEOUT_MINUTES))) {
            return $backup->failed('The backup did not finish.');
        }

        return $backup;
    }

    /**
     * Get the newest backup that a trigger took, whether it succeeded or not.
     */
    public function latest(BackupTrigger $trigger): ?Backup
    {
        $id = collect($this->ids())->first(fn (string $id): bool => preg_match(self::ID_PATTERN, $id, $matches) === 1 && $matches[1] === $trigger->value);

        return $id === null ? null : $this->find($id);
    }

    public function oldest(): ?Backup
    {
        $id = collect($this->ids())->last();

        return $id === null ? null : $this->find($id);
    }

    public function newestSuccessful(): ?Backup
    {
        foreach ($this->ids() as $id) {
            $backup = $this->find($id);

            if ($backup?->hasSucceeded()) {
                return $backup;
            }
        }

        return null;
    }

    /**
     * The newest successful backup cannot be deleted, so there is always one to restore, including
     * the one that a rollback needs after an update.
     */
    public function isProtected(Backup $backup): bool
    {
        return $backup->hasSucceeded() && $this->newestSuccessful()?->id === $backup->id;
    }

    /**
     * Record that a backup has started.
     */
    public function start(BackupTrigger $trigger): Backup
    {
        $startedAt = CarbonImmutable::now()->utc();
        $id = $startedAt->format('Ymd-His').'-'.$trigger->value;

        for ($suffix = 2; $this->disk()->exists("{$id}.json"); $suffix++) {
            $id = $startedAt->format('Ymd-His')."-{$trigger->value}-{$suffix}";
        }

        return $this->save(new Backup(
            id: $id,
            trigger: $trigger,
            status: BackupStatus::Running,
            startedAt: $startedAt,
            appVersion: config('app.version'),
        ));
    }

    public function save(Backup $backup): Backup
    {
        $this->disk()->put($backup->manifestFileName(), json_encode($backup->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $backup;
    }

    public function delete(Backup $backup): void
    {
        if ($this->isProtected($backup)) {
            throw new LogicException('The newest successful backup cannot be deleted.');
        }

        $this->disk()->delete([$backup->archiveFileName(), $backup->manifestFileName()]);
    }

    /**
     * Get the absolute path of a backup's archive.
     */
    public function archivePath(Backup $backup): string
    {
        return $this->path($backup->archiveFileName());
    }

    /**
     * Get the absolute path of a file on the backups disk.
     */
    public function path(string $file): string
    {
        return $this->disk()->path($file);
    }

    private function disk(): Filesystem
    {
        return Storage::disk('backups');
    }
}
