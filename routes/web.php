<?php

use Illuminate\Support\Facades\Route;

if (app()->environment(['local', 'testing'])) {
    Route::redirect('/', '/diseno');
    Route::inertia('/diseno', 'DesignSystem')->name('design');
}
