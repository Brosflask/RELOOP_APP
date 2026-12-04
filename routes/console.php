<?php

use Illuminate\Console\Scheduling\Schedule;

/*
| Scheduled jobs from each module. The server runs `php artisan schedule:run`
| every minute (cron) and `php artisan queue:work` (supervisor).
*/

App\Console\Dev2Schedule::register(app(Schedule::class));
App\Console\Dev4Schedule::register(app(Schedule::class));

// Developer 1: delete stories (and their photos) two days after they expire.
app(Schedule::class)->command('model:prune', ['--model' => [App\Models\Story::class]])->daily()->withoutOverlapping();
