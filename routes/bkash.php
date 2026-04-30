<?php

use Delwarhossaindev\Bkash\Http\Controllers\BkashController;
use Illuminate\Support\Facades\Route;

Route::get(config('bkash.callback_url', '/bkash/callback'), [BkashController::class, 'callback'])
    ->name('bkash.callback');
