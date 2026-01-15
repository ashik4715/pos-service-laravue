<?php

use Illuminate\Support\Facades\Route;

// SPA entry (Vue 3)
Route::view('/', 'app');

// Catch-all so Vue Router can handle client-side routes.
Route::view('/{any}', 'app')->where('any', '.*');
