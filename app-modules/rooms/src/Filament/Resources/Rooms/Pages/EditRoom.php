<?php

namespace Modules\Rooms\Filament\Resources\Rooms\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Rooms\Filament\Resources\Rooms\Actions\GeneratePairingCodeAction;
use Modules\Rooms\Filament\Resources\Rooms\Actions\ShowPairingCodeAction;
use Modules\Rooms\Filament\Resources\Rooms\Actions\UnpairTabletAction;
use Modules\Rooms\Filament\Resources\Rooms\RoomResource;
use Modules\Rooms\Models\Room;

class EditRoom extends EditRecord
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            GeneratePairingCodeAction::make(),
            UnpairTabletAction::make(),
            DeleteAction::make()
                ->disabled(fn (Room $record): bool => $record->activeDevice !== null)
                ->using(fn (Room $record): bool => $this->deleteUnlessReferenced($record))
                ->failureNotificationTitle(fn (Room $record): string => "Room {$record->room_number} can't be deleted")
                ->failureNotificationBody('It has order history, which must be kept. Deactivate the room instead, so it can no longer place orders.'),
        ];
    }

    /**
     * The pairing-code dialog. It has no button: Pair tablet opens it once the code exists.
     */
    public function showPairingCodeAction(): ShowPairingCodeAction
    {
        return ShowPairingCodeAction::make();
    }

    /**
     * Deletes the room, or returns false when the database refuses because other records
     * still reference it. Orders do (orders.room_id restricts deletes), but this module
     * does not know about orders, so it relies on the foreign key rather than a query.
     *
     * The delete runs in its own transaction, which is a savepoint when one is already open.
     * PostgreSQL refuses every later query in a transaction after a failed statement, so the
     * refusal is rolled back to the savepoint and any enclosing transaction stays usable.
     */
    private function deleteUnlessReferenced(Room $room): bool
    {
        try {
            return DB::transaction(fn (): bool => (bool) $room->delete());
        } catch (QueryException $exception) {
            // SQLSTATE class 23 is an integrity constraint violation (SQLite 23000, PostgreSQL 23503).
            if (! str_starts_with((string) $exception->getCode(), '23')) {
                throw $exception;
            }

            return false;
        }
    }
}
