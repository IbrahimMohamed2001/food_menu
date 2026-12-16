<?php

namespace Modules\Rooms\Filament\Resources\Rooms\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('room_number')
                    ->label('Room')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('floor')
                    ->label('Floor')
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('tablet_status')
                    ->label('Tablet')
                    ->state(fn (Room $record): ?string => match (true) {
                        $record->activeDevice === null => null,
                        $record->activeDevice->isOnline() => 'Online',
                        default => 'Offline',
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'danger')
                    ->tooltip(fn (Room $record): ?string => $record->activeDevice?->isOnline() === false
                        ? 'No contact for '.Device::OFFLINE_AFTER_MINUTES.' minutes or more'
                        : null)
                    ->placeholder('Not paired'),
                TextColumn::make('activeDevice.last_seen_at')
                    ->label('Last seen')
                    ->since()
                    ->dateTimeTooltip()
                    ->placeholder('Never')
                    ->sortable(),
                TextColumn::make('activeDevice.app_version')
                    ->label('App version')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('activeDevice.paired_at')
                    ->label('Tablet paired')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('room_number')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active'),
                SelectFilter::make('tablet')
                    ->label('Tablet')
                    ->options([
                        'online' => 'Online',
                        'offline' => 'Offline',
                        'not_paired' => 'Not paired',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'online' => $query->whereHas('activeDevice', fn (Builder $devices) => $devices->online()),
                        'offline' => $query->whereHas('activeDevice', fn (Builder $devices) => $devices->offline()),
                        'not_paired' => $query->whereDoesntHave('activeDevice'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
