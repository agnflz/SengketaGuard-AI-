<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/', 'landing.index');
Route::view('/login', 'auth.login');
Route::view('/dashboard', 'dashboard.index');
Route::get('/upload', function () {
    return view('upload.index');
})->name('upload.index');

Route::post('/upload', function () {
    // Nanti dihubungkan ke controller / AI pipeline
    return back()->with('status', 'Data diterima untuk dianalisis.');
})->name('upload.store');

Route::get('/approval', function () {
    // Saat belum ada data dari owner, kirim [] -> otomatis kosong & badge tersembunyi
    $pendingCases = [];
    return view('approval.index', compact('pendingCases'));
})->name('approval.index');

Route::get('/disputes', function () {
    return view('disputes.index');
})->name('disputes.index');

Route::get('/history', function () {
    return view('history.index');
})->name('history.index');

Route::get('/simulation', function () {
    return view('simulation.index', [
        'simulationTickets' => session('mock_shopee_tickets', []),
    ]);
})->name('simulation.index');
