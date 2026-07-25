<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/docs/');
});

Route::get('/api/documentation', fn () => redirect('/docs/'));
