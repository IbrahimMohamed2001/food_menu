<?php

namespace App\Filament\Pages;

use App\Actions\Backups\CreateBackup;
use App\Enums\AuditArea;
use App\Enums\BackupTrigger;
use App\Exceptions\BackupAlreadyRunningException;
use App\Support\AuditLog;
use App\Support\Backups\Backup;
use App\Support\Backups\BackupRepository;
use App\Support\Backups\DiskSpace;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * The backups kept on the server (administrators only): download one to keep a copy elsewhere,
 * take one now, and delete old ones to free disk space. Restoring is a command on the server,
 * because the panel cannot safely replace its own database while it runs.
 */
class Backups extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?int $navigationSort = 30;

    protected static ?string $title = 'Backups';

    public static function canAccess(): bool
    {
        return Gate::allows('manage-backups');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backUpNow')
                ->label('Back up now')
                ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                ->authorize(fn (): bool => Gate::allows('manage-backups'))
                ->action(fn (CreateBackup $createBackup) => $this->backUpNow($createBackup)),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->description(fn (): ?string => $this->diskDescription())
            ->records(fn (int $page, int $recordsPerPage): LengthAwarePaginator => $this->paginatedRecords($page, $recordsPerPage))
            ->resolveSelectedRecordsUsing(fn (array $keys, bool $isTrackingDeselectedKeys, array $deselectedKeys): Collection => $this->selectedRecords($keys, $isTrackingDeselectedKeys, $deselectedKeys))
            ->checkIfRecordIsSelectableUsing(fn (array $record): bool => ! $record['is_protected'])
            ->columns([
                TextColumn::make('started_at')
                    ->label('Taken')
                    ->dateTime('j M Y, H:i'),
                TextColumn::make('trigger')
                    ->label('Type'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('size_in_bytes')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => Number::fileSize($state, precision: 1))
                    ->placeholder('—'),
                TextColumn::make('failure_reason')
                    ->label('Problem')
                    ->wrap()
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (array $record): bool => $record['has_succeeded'])
                    ->url(fn (array $record): string => route('filament.admin.backups.download', ['backup' => $record['id']])),
                Action::make('delete')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Delete this backup?')
                    ->modalDescription('It is deleted from the server for good.')
                    ->hidden(fn (array $record): bool => $record['is_protected'])
                    ->authorize(fn (): bool => Gate::allows('manage-backups'))
                    ->action(fn (array $record, BackupRepository $backups) => $this->deleteBackups($backups, [$record['id']])),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelected')
                    ->label('Delete selected')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Delete the selected backups?')
                    ->modalDescription('They are deleted from the server for good.')
                    ->authorize(fn (): bool => Gate::allows('manage-backups'))
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records, BackupRepository $backups) => $this->deleteBackups($backups, $records->pluck('id')->all())),
            ])
            ->emptyStateHeading('No backups yet')
            ->emptyStateDescription('The nightly backup creates the first one, or choose Back up now.');
    }

    private function backUpNow(CreateBackup $createBackup): void
    {
        // Large hotels' images can take longer to copy than a web request is normally allowed.
        set_time_limit(600);

        try {
            $backup = $createBackup->handle(BackupTrigger::Manual);
        } catch (BackupAlreadyRunningException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        $backup->hasSucceeded()
            ? Notification::make()->success()->title('Backup created')->body(Number::fileSize($backup->sizeInBytes ?? 0, precision: 1))->send()
            : Notification::make()->danger()->title('The backup failed')->body($backup->failureReason)->send();

        $this->resetTable();
    }

    /**
     * @param  list<string>  $ids
     */
    private function deleteBackups(BackupRepository $backups, array $ids): void
    {
        $deletedCount = 0;
        $keptNewest = false;

        foreach ($backups->findMany($ids) as $backup) {
            if ($backups->isProtected($backup)) {
                $keptNewest = true;

                continue;
            }

            $backups->delete($backup);
            app(AuditLog::class)->record(AuditArea::Backups, "Deleted the backup of {$backup->describeStart()}");
            $deletedCount++;
        }

        Notification::make()
            ->success()
            ->title(sprintf('Deleted %d %s', $deletedCount, Str::plural('backup', $deletedCount)))
            ->body($keptNewest ? 'The newest successful backup was kept, so there is always one to restore.' : null)
            ->send();

        $this->resetTable();
    }

    private function paginatedRecords(int $page, int $recordsPerPage): LengthAwarePaginator
    {
        $backups = app(BackupRepository::class);
        $ids = $backups->ids();

        return new LengthAwarePaginator(
            items: $this->toRecords($backups, $backups->findMany(array_slice($ids, ($page - 1) * $recordsPerPage, $recordsPerPage))),
            total: count($ids),
            perPage: $recordsPerPage,
            currentPage: $page,
        );
    }

    /**
     * Selections come from the browser, so only real backup IDs are resolved.
     *
     * @param  list<string>  $keys
     * @param  list<string>  $deselectedKeys
     * @return Collection<string, array<string, mixed>>
     */
    private function selectedRecords(array $keys, bool $isTrackingDeselectedKeys, array $deselectedKeys): Collection
    {
        $backups = app(BackupRepository::class);

        $ids = $isTrackingDeselectedKeys
            ? array_values(array_diff($backups->ids(), $deselectedKeys))
            : $keys;

        return $this->toRecords($backups, $backups->findMany($ids));
    }

    /**
     * @param  Collection<int, Backup>  $backupList
     * @return Collection<string, array<string, mixed>>
     */
    private function toRecords(BackupRepository $backups, Collection $backupList): Collection
    {
        $newestSuccessfulId = $backups->newestSuccessful()?->id;

        return $backupList->mapWithKeys(fn (Backup $backup): array => [$backup->id => [
            'id' => $backup->id,
            'started_at' => $backup->startedAt,
            'trigger' => $backup->trigger,
            'status' => $backup->status,
            'size_in_bytes' => $backup->sizeInBytes,
            'failure_reason' => $backup->failureReason,
            'has_succeeded' => $backup->hasSucceeded(),
            'is_protected' => $backup->id === $newestSuccessfulId,
        ]]);
    }

    private function diskDescription(): ?string
    {
        $directory = app(BackupRepository::class)->path('');
        $diskSpace = app(DiskSpace::class);
        $usedPercent = $diskSpace->usedPercent($directory);

        if ($usedPercent === null) {
            return null;
        }

        return sprintf(
            'The server\'s disk is %d%% full, with %s free. The newest successful backup cannot be deleted, so there is always one to restore.',
            floor($usedPercent),
            Number::fileSize($diskSpace->freeBytes($directory), precision: 1),
        );
    }
}
