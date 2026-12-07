<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    abort_if(app()->environment('production'), 404);

    return view('welcome');
});

Route::view('/parser/install', 'parser.install')
    ->name('parser.install');
