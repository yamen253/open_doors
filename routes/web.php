<?php

use Illuminate\Support\Facades\Route;



// استدعاء ملف مسارات الأدمن
require __DIR__ . '/admin.php';


Route::get('/', function () {
    return view('welcome');
});
