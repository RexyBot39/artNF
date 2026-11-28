<?php

use Illuminate\Support\Facades\Schedule;

// Plan §8: high-priority feeds are checked every 15–60 minutes; slower sources reconcile daily.
Schedule::command('observatory:sources-due')->everyFifteenMinutes();
Schedule::command('observatory:scan-movements')->weeklyOn(1, '06:00');
