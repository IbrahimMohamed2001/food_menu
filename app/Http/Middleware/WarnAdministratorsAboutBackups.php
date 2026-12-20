<?php

namespace App\Http\Middleware;

use App\Filament\Pages\Backups;
use App\Support\Backups\BackupHealth;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows administrators a toast notification on the admin panel's pages when the nightly backup
 * failed or did not run, or the server's disk is filling up.
 *
 * Each warning appears once per session, and stays until it is closed. A new failure appears
 * again, because its key differs.
 */
class WarnAdministratorsAboutBackups
{
    private const SHOWN_WARNINGS_SESSION_KEY = 'backups.shown_warnings';

    public function __construct(private readonly BackupHealth $backupHealth) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Page visits only: Livewire's own requests, such as the order polls, are not page loads.
        if ($request->isMethod('GET') && ! $request->hasHeader('X-Livewire') && Gate::allows('manage-backups')) {
            $this->sendNewWarnings($request);
        }

        return $next($request);
    }

    private function sendNewWarnings(Request $request): void
    {
        $shownWarnings = $request->session()->get(self::SHOWN_WARNINGS_SESSION_KEY, []);

        foreach ($this->backupHealth->warnings() as $warning) {
            if (in_array($warning->key, $shownWarnings, true)) {
                continue;
            }

            Notification::make()
                ->warning()
                ->title($warning->title)
                ->body($warning->body)
                ->persistent()
                ->actions([
                    Action::make('openBackups')
                        ->label('Open Backups')
                        ->button()
                        ->url(Backups::getUrl()),
                ])
                ->send();

            $shownWarnings[] = $warning->key;
        }

        $request->session()->put(self::SHOWN_WARNINGS_SESSION_KEY, $shownWarnings);
    }
}
