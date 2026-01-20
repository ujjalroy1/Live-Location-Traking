<?php

use App\Http\Controllers\LocationController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

// Route::get('/',[LocationController::class,'index'])->name('locations.index');
// Route::post('location/update',[LocationController::class,'update'])->name('location.update');


Route::get('/', [LocationController::class, 'index'])->name('locations.index');
Route::post('location/update', [LocationController::class, 'update'])->name('location.update');