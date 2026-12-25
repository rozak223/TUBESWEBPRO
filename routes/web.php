<?php

use App\Http\Controllers\Admin\AgentController as AdminAgentController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\BusRouteController as AdminBusRouteController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FleetController as AdminFleetController;
use App\Http\Controllers\Admin\PromoController as AdminPromoController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Client\BookingController as ClientBookingController;
use App\Http\Controllers\Client\HomeController as ClientHomeController;
use Illuminate\Support\Facades\Route;

// Client Public Routes
Route::get('/', [ClientHomeController::class, 'index'])->name('client.home');
Route::get('/jadwal', [ClientHomeController::class, 'schedules'])->name('client.schedules');

Route::get('/pesan/{schedule}', [ClientBookingController::class, 'create'])->name('client.bookings.create');
Route::post('/pesan/{schedule}', [ClientBookingController::class, 'store'])->name('client.bookings.store');
Route::post('/api/cek-promo', [ClientBookingController::class, 'validatePromo'])->name('client.promo.validate');

Route::get('/cek-booking', [ClientBookingController::class, 'lookupForm'])->name('client.bookings.lookup');
Route::post('/cek-booking', [ClientBookingController::class, 'lookup'])->name('client.bookings.lookup.submit');

Route::get('/tiket/{booking:kode_booking}', [ClientBookingController::class, 'show'])->name('client.bookings.show');
Route::post('/tiket/{booking:kode_booking}/bayar', [ClientBookingController::class, 'confirmPayment'])->name('client.bookings.pay');
Route::post('/tiket/{booking:kode_booking}/refund', [ClientBookingController::class, 'requestRefund'])->name('client.bookings.refund');
Route::get('/tiket/{booking:kode_booking}/reschedule', [ClientBookingController::class, 'showReschedule'])->name('client.bookings.reschedule');
Route::post('/tiket/{booking:kode_booking}/reschedule', [ClientBookingController::class, 'processReschedule'])->name('client.bookings.reschedule.process');

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    // Route::post('/demo-login/{role}', [AuthController::class, 'quickDemoLogin'])->whereIn('role', ['admin', 'client'])->name('login.demo');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Client Routes
Route::middleware('auth')->group(function () {
    Route::get('/tiket-saya', [ClientBookingController::class, 'myBookings'])->name('client.my-bookings');
});

// Admin Panel Routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('fleets', AdminFleetController::class)->except(['show']);
        Route::resource('routes', AdminBusRouteController::class)->except(['show']);
        Route::resource('schedules', AdminScheduleController::class)->except(['show']);
        Route::resource('agents', AdminAgentController::class)->except(['show']);
        Route::resource('promos', AdminPromoController::class)->except(['show']);

        Route::get('passengers', [AdminBookingController::class, 'passengers'])->name('passengers.index');

        Route::get('bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/create', [AdminBookingController::class, 'create'])->name('bookings.create');
        Route::post('bookings', [AdminBookingController::class, 'store'])->name('bookings.store');
        Route::get('bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::patch('bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.status');
        Route::post('bookings/{booking}/refund', [AdminBookingController::class, 'processRefund'])->name('bookings.refund');
        Route::post('bookings/{booking}/reschedule', [AdminBookingController::class, 'reschedule'])->name('bookings.reschedule');
    });
