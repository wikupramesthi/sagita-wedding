<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('records:expire')->hourly();
Schedule::command('consultations:remind-followups')->everyThirtyMinutes();
Schedule::command('package-offers:remind-expiry')->hourly();
Schedule::command('package-offers:remind-response')->everyThirtyMinutes();
Schedule::command('package-offer-requests:remind-sla')->everyThirtyMinutes();
Schedule::command('orders:remind-sla')->everyThirtyMinutes();
Schedule::command('orders:remind-pending-expiry')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('orders:remind-balance-due')->dailyAt('08:00');
Schedule::command('analytics:payments-alert')->hourly()->withoutOverlapping();
Schedule::command('analytics:payments-report --frequency=daily')->dailyAt('07:30')->withoutOverlapping();
Schedule::command('analytics:payments-report --frequency=weekly')->weeklyOn(1, '07:30')->withoutOverlapping();
Schedule::command('checkouts:remind-abandoned')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('checklists:remind-due')->dailyAt('08:15');
Schedule::command('orders:prune-audit')->weeklyOn(0, '03:15');
Schedule::command('sita:prune-analytics')->dailyAt('03:30');
Schedule::call(fn () => DB::table('site_visits')->where('visited_at', '<', now()->subMonths(13))->delete())
    ->dailyAt('02:30')
    ->name('site-visits:prune');
