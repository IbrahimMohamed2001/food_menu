<?php

namespace App\Support\Backups;

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use Carbon\CarbonImmutable;

/**
 * One backup on the server's backups disk.
 *
 * A backup is a zip archive with the database and the uploaded images, plus a small JSON
 * manifest next to it that records what took it and how it ended. A failed attempt keeps its
 * manifest without an archive, so administrators see the failure on the Backups page.
 */
final readonly class Backup
{
    public function __construct(
        public string $id,
        public BackupTrigger $trigger,
        public BackupStatus $status,
        public CarbonImmutable $startedAt,
        public ?CarbonImmutable $finishedAt = null,
        public ?int $sizeInBytes = null,
        public ?string $failureReason = null,
        public ?string $appVersion = null,
    ) {}

    public function succeeded(int $sizeInBytes): self
    {
        return new self(
            id: $this->id,
            trigger: $this->trigger,
            status: BackupStatus::Succeeded,
            startedAt: $this->startedAt,
            finishedAt: CarbonImmutable::now(),
            sizeInBytes: $sizeInBytes,
            appVersion: $this->appVersion,
        );
    }

    public function failed(string $reason): self
    {
        return new self(
            id: $this->id,
            trigger: $this->trigger,
            status: BackupStatus::Failed,
            startedAt: $this->startedAt,
            finishedAt: $this->finishedAt ?? CarbonImmutable::now(),
            failureReason: $reason,
            appVersion: $this->appVersion,
        );
    }

    public function hasSucceeded(): bool
    {
        return $this->status === BackupStatus::Succeeded;
    }

    /**
     * When the backup was taken, on the hotel's clock, such as "20 Dec 2026, 03:00".
     */
    public function describeStart(): string
    {
        return $this->startedAt->setTimezone(config('app.display_timezone'))->format('j M Y, H:i');
    }

    public function archiveFileName(): string
    {
        return "{$this->id}.zip";
    }

    public function manifestFileName(): string
    {
        return "{$this->id}.json";
    }

    /**
     * @return array{id: string, trigger: string, status: string, started_at: string, finished_at: ?string, size_in_bytes: ?int, failure_reason: ?string, app_version: ?string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'trigger' => $this->trigger->value,
            'status' => $this->status->value,
            'started_at' => $this->startedAt->toIso8601ZuluString(),
            'finished_at' => $this->finishedAt?->toIso8601ZuluString(),
            'size_in_bytes' => $this->sizeInBytes,
            'failure_reason' => $this->failureReason,
            'app_version' => $this->appVersion,
        ];
    }

    /**
     * @param  array{id: string, trigger: string, status: string, started_at: string, finished_at?: ?string, size_in_bytes?: ?int, failure_reason?: ?string, app_version?: ?string}  $attributes
     */
    public static function fromArray(array $attributes): self
    {
        return new self(
            id: $attributes['id'],
            trigger: BackupTrigger::from($attributes['trigger']),
            status: BackupStatus::from($attributes['status']),
            startedAt: CarbonImmutable::parse($attributes['started_at']),
            finishedAt: isset($attributes['finished_at']) ? CarbonImmutable::parse($attributes['finished_at']) : null,
            sizeInBytes: $attributes['size_in_bytes'] ?? null,
            failureReason: $attributes['failure_reason'] ?? null,
            appVersion: $attributes['app_version'] ?? null,
        );
    }
}
