<?php

namespace App\Filament\Resources\AuditEntries\Pages;

use App\Filament\Resources\AuditEntries\AuditEntryResource;
use App\Models\AuditSetting;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;

class ListAuditEntries extends ListRecords
{
    protected static string $resource = AuditEntryResource::class;

    protected static ?string $title = 'Audit log';

    public function getSubheading(): string
    {
        $months = AuditSetting::current()->retention_months;

        return sprintf(
            'What staff changed, and when. Entries are kept for %d %s. Each order keeps its own history of status changes.',
            $months,
            Str::plural('month', $months),
        );
    }
}
