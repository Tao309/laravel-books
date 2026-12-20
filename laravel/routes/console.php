<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('process-runs:clear')->daily();
Schedule::command('products:clear-old')->daily();
