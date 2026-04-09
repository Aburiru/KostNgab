<?php

use App\Http\Controllers\BoardingHouseController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CityController;
use Illuminate\Support\Facades\Route;
use App\Repositories\CityRepository;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('category.show');

Route::get('/city/{slug}', [CityController::class, 'show'])->name('city.show');

Route::get('/kos/{slug}', [BoardingHouseController::class, 'show'])->name('kos.show');

Route::get('/kos/{slug}/rooms', [BoardingHouseController::class, 'rooms'])->name('kos.rooms');

Route::get('/kos/{slug}/booking', [BoardingHouseController::class, 'booking'])->name('booking');

Route::post('/kos/{slug}/booking/save', [BookingController::class, 'saveInformation'])->name('booking.information.save');
Route::get('/kos/{slug}/checkout', [BookingController::class, 'checkout'])->name('booking.checkout');
Route::post('/kos/{slug}/booking/payment', [BookingController::class, 'payment'])->name('booking.payment');



Route::get('/find-kos', [BoardingHouseController::class, 'find'])->name('find-kos');

Route::get('/find-kos/result', [BoardingHouseController::class, 'findResult'])->name('find-kos-result');
Route::get('/boarding-house/{slug}', [BoardingHouseController::class, 'show'])->name('boarding-house.show');

Route::get('/check-booking', [BookingController::class, 'check'])->name('check-booking');
Route::post('/check-booking/details', [BookingController::class, 'show'])->name('check-booking.show');

Route::get('/booking-success', [BookingController::class, 'success'])->name('booking.success');

Route::get('/debug-repo', function () {
    if (class_exists(CityRepository::class)) {
        return "Class Ketemu!";
    } else {
        return "Class Tetap Tidak Ada!";
    }
});