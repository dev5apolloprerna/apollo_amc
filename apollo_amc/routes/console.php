<?php

use App\Models\RefreshToken;
use Illuminate\Support\Facades\Schedule;

// Housekeeping: purge refresh tokens that expired or were revoked more than 30 days ago.
Schedule::call(function () {
    RefreshToken::where('expires_at', '<', now()->subDays(30))
        ->orWhere('revoked_at', '<', now()->subDays(30))
        ->delete();
})->dailyAt('02:30')->name('purge-refresh-tokens')->withoutOverlapping();

// Subscription statuses + renewal reminders (15/7/3/1/0 days), 06:15 IST daily.
Schedule::command('apollo:subscriptions:sweep')->dailyAt('00:45')->name('subscription-sweep')->withoutOverlapping();

// AMC contract and warranty statuses by date, 05:35 IST daily.
Schedule::command('apollo:amc:sweep')->dailyAt('00:05')->name('amc-sweep')->withoutOverlapping();

// Service visits missed on their planned date → overdue, 05:40 IST daily.
Schedule::command('apollo:visits:sweep')->dailyAt('00:10')->name('visit-sweep')->withoutOverlapping();

// Reminders, renewal pipeline and quotation expiry (idempotent; customer emails 08:00–20:00).
Schedule::command('apollo:notifications:run')->hourlyAt(15)->name('notifications')->withoutOverlapping();

// Nightly backup of database + uploads (kept BACKUP_KEEP_DAYS days).
Schedule::command('apollo:backup')->dailyAt('02:30')->name('backup')->withoutOverlapping();

// Heartbeat so `apollo:doctor --production` can tell the scheduler is running.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::put('apollo:scheduler-heartbeat', now()->toIso8601String(), 3600))->everyMinute()->name('scheduler-heartbeat');
