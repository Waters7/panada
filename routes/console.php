<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Jadwal PANADA. Di server: cron `* * * * * cd /path/panada && php artisan schedule:run >> /dev/null 2>&1`
 * (lihat docs/PRODUKSI.md).
 */
Schedule::command('panada:cadangan --berkas')->dailyAt('01:30')->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->daily();
Schedule::command('model:prune')->daily();
