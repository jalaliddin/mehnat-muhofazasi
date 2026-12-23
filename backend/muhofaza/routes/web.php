<?php

use App\Http\Controllers\ShortLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// SMS dagi qisqa havola. `web` guruhisiz — har ochilishda sessiya yaratilmasin.
Route::get('/s/{code}', ShortLinkController::class)
    ->where('code', '[A-Za-z0-9]+')
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1');
