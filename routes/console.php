<?php

use App\Models\Footprint;
use App\Models\Persona;
use Illuminate\Support\Facades\Schedule;

// Simulation footprints are stamped in 2006 — keep them out of the 30-day prune.
// Single-replica Starter compute does not need onOneServer() or a DB cache mutex.
Schedule::call(fn () => Footprint::query()
    ->where('last_visited_at', '<', now()->subDays(30))
    ->whereNotIn('visitor_id', Persona::query()->select('user_id'))
    ->delete())
    ->dailyAt('00:00')
    ->name('social:prune-footprints');

// Omit engawa:tick from schedule:list while disabled so Laravel Cloud never wakes
// the environment for a no-op tick. When re-enabled, align at 00:00 UTC to share
// the single daily wake window (redeploy required after toggling ENGAWA_SIM_ENABLED).
if (config()->boolean('engawa.simulation.enabled')) {
    Schedule::command('engawa:tick')
        ->dailyAt('00:00')
        ->name('engawa:tick');
}
