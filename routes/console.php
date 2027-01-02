<?php

use Illuminate\Support\Facades\Schedule;

// Butuh cron di server: * * * * * cd /var/www/santoso && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('santoso:alpa-otomatis')->dailyAt('01:00');
