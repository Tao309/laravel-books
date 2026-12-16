<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('process-runs:clear')->weeklyOn(1, '00:00')->skip(function () {
    return now()->weekOfYear % 2 !== 0;
});

Schedule::command('products:clear-old')->monthlyOn(2, '00:00');
