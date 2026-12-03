<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('rinciin:subscriptions:reconcile')->everyMinute();
Schedule::command('rinciin:subscriptions:expire')->hourly();
Schedule::command('rinciin:qris:expire-pending')->everyFiveMinutes();
Schedule::command('rinciin:otp:prune')->dailyAt('02:00');
