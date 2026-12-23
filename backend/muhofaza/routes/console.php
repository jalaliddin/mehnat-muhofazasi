<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Yaqinlashayotgan va muddati o'tgan imtihonlar bo'yicha bildirishnomalar — har kuni ertalab.
// Docker'da `scheduler` xizmati (php artisan schedule:work) ishga tushiradi.
Schedule::command('exams:check-notifications')->dailyAt('08:00')->timezone('Asia/Tashkent');

// Test nazorati suratlarini saqlash muddatidan keyin va yetim fayllarni o'chirish — har kuni tunda.
Schedule::command('proctoring:prune')->dailyAt('03:00')->timezone('Asia/Tashkent');
