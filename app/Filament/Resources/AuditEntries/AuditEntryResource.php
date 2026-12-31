<?php

namespace App\Filament\Resources\AuditEntries;

use App\Filament\Resources\AuditEntries\Pages\ListAuditEntries;
use App\Filament\Resources\AuditEntries\Tables\AuditEntriesTable;
use App\Models\AuditEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The Audit log screen (administrators only): a list to read and filter, with nothing to change.
 */
class AuditEntryResource extends Resource
{
    protected static ?string $model = AuditEntry::class;

    protected static ?string $slug = 'audit-log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?string $navigationLabel = 'Audit log';

    protected static ?string $breadcrumb = 'Audit log';

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'entry';

    protected static ?string $pluralModelLabel = 'audit log';

    public static function table(Table $table): Table
    {
        return AuditEntriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditEntries::route('/'),
        ];
    }
}
