<?php

namespace App\Filament\Resources\AuditEntries\Tables;

use App\Enums\AuditArea;
use App\Filament\Tables\DateRangeFilter;
use App\Models\AuditEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y, H:i'),
                TextColumn::make('user_name')
                    ->label('Who')
                    ->placeholder('On the server'),
                TextColumn::make('area')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('description')
                    ->label('What')
                    ->wrap()
                    ->searchable(),
            ])
            // By ID, so the changes of one save, made in the same second, keep their order.
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Staff member')
                    ->options(fn (): array => AuditEntry::staffNames())
                    ->searchable(),
                SelectFilter::make('area')
                    ->options(AuditArea::class),
                DateRangeFilter::make('created_at')
                    ->label('Changed'),
            ])
            ->emptyStateHeading('No changes yet');
    }
}
