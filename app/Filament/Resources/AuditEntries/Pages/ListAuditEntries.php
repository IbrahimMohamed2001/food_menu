<?php

namespace App\Filament\Resources\AuditEntries\Pages;

use App\Enums\AuditArea;
use App\Filament\Resources\AuditEntries\AuditEntryResource;
use App\Models\AuditSetting;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ListAuditEntries extends ListRecords
{
    protected static string $resource = AuditEntryResource::class;

    protected static ?string $title = 'Audit log';

    public function getSubheading(): string
    {
        $months = AuditSetting::current()->retention_months;

        return sprintf(
            'What staff changed, and when. Entries are kept for %d %s.',
            $months,
            Str::plural('month', $months),
        );
    }

    /**
     * Orders change status all day, so the other changes have a tab where they are easy to find.
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'orders' => Tab::make('Orders')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('area', AuditArea::Orders)),
            'other' => Tab::make('Other changes')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNot('area', AuditArea::Orders)),
        ];
    }
}
