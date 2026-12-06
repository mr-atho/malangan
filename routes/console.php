<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('users:prune-unverified')->dailyAt('03:00');

Artisan::command('uploads:prune {--hours=24}', function () {
    $this->info(\App\Support\StagedUpload::prune((int) $this->option('hours')) . ' foto sementara dihapus.');
})->purpose('Hapus foto unggahan sementara yang tidak jadi dipakai');

Schedule::command('uploads:prune')->dailyAt('03:30');
