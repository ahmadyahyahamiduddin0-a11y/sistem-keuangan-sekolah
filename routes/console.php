<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal otomatis pengingat tunggakan SPP bulanan setiap tanggal 10 pukul 08:00
Schedule::command('wa:pengingat-tunggakan')
    ->monthlyOn(10, '08:00')
    ->withoutOverlapping();
