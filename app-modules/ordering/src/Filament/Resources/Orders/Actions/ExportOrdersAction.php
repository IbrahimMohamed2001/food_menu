<?php

namespace Modules\Ordering\Filament\Resources\Orders\Actions;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Ordering\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Ordering\Support\OrdersCsv;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Orders screen action that downloads the listed orders, of the open tab and with its filters, as a
 * CSV file (M15). Administrators only, like the revenue on the dashboard.
 *
 * Filament's own export runs on a queue, and the installation package has no queue worker.
 */
class ExportOrdersAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'export_orders';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Export CSV')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->authorize('view-reports')
            ->tooltip('Every order of this tab that matches the filters')
            ->action(function (ListOrders $livewire): StreamedResponse {
                $orders = $livewire->getFilteredTableQuery();

                $fileName = sprintf(
                    '%s-orders-%s.csv',
                    Str::slug(config('app.name')),
                    now(config('app.display_timezone'))->format('Y-m-d-Hi'),
                );

                return response()->streamDownload(function () use ($orders): void {
                    $stream = fopen('php://output', 'w');

                    (new OrdersCsv)->write($orders, $stream);

                    fclose($stream);
                }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }
}
