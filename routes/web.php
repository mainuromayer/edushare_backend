<?php

use Illuminate\Support\Facades\Route;




Route::get('/', function () {
    // return view('frontend.welcome');
    return redirect()->route('login');
})->name('home');


require __DIR__.'/auth.php';
require __DIR__.'/api.php';
