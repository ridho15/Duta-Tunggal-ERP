<?php

namespace App\Observers;

use App\Models\JournalEntry;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class JournalEntryObserver
{
    public function created(JournalEntry $entry): void
    {
        $amount = $entry->debit > 0 ? $entry->debit : $entry->credit;

        $title = sprintf('Journal Entry: %s', $entry->reference ?? $entry->id);
        $body = $entry->description ?: (sprintf('%s ID: %s — Rp%s', $entry->journal_type ?? 'Journal', $entry->id, number_format($amount, 0, ',', '.')));

        $notification = Notification::make()
            ->title($title)
            ->body($body)
            ->success();

        // Add a clickable View action if the Filament journal entry view route is available
        if (Route::has('filament.resources.journal-entries.view')) {
            $action = Action::make('View')
                ->url(route('filament.resources.journal-entries.view', ['record' => $entry->id]));

            $notification->actions([$action]);
        }

        // If running in console (background jobs / tests) persist to database for all users
        if (app()->runningInConsole()) {
            foreach (User::all() as $user) {
                $notification->sendToDatabase($user, true);
            }

            return;
        }

        // For regular web requests, send immediate session notification and persist for current user
        $notification->send();

        if ($user = Auth::user()) {
            $notification->sendToDatabase($user);
        }
    }
}
