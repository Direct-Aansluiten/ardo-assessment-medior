<?php

use Illuminate\Support\Facades\Schedule;

// Keeps "today" filled with demo data while the containers run. The `scheduler`
// service in compose.yaml runs this schedule.
Schedule::command('demo:fill-readings')->everyFiveMinutes();
