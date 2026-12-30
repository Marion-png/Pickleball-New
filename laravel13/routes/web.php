<?php
use App\Http\Controllers\CourtController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CourtController::class, 'home'])->name('home');
Route::get('/courts', [CourtController::class, 'index'])->name('courts.index');
Route::get('/courts/{court}', [CourtController::class, 'show'])->name('courts.show');
Route::get('/book', [ReservationController::class, 'create'])->name('book.create');
Route::post('/book', [ReservationController::class, 'store'])->middleware('throttle:10,1')->name('book.store');
Route::get('/book/success', fn () => session('booking') ? view('success') : redirect()->route('home'))->name('book.success');
