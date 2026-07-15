<?php

use Illuminate\Support\Facades\Route;

// Route web mặc định hiển thị trang welcome của Laravel.
Route::get('/', function () {
    return view('welcome');
});
