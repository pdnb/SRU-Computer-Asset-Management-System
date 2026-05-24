<?php

use App\Http\Controllers\QrImageController;
use App\Http\Controllers\QrPrintController;
use App\Http\Middleware\EnsureCanUseAssetQr;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Qr\ScanAssetPage;
use App\Livewire\Qr\ScanDeskPage;
use App\Livewire\RoomMapPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::room-map')->name('room-map');

/*
|--------------------------------------------------------------------------
| Public QR scan routes
|--------------------------------------------------------------------------
*/

// Desk QR — accessible without login; staff/admin get enhanced view
Route::get('/d/{desk:qr_token}', ScanDeskPage::class)->name('qr.desk');

// QR SVG image — public (used in print pages and external embeds)
Route::get('/qr/desk/{desk:qr_token}.svg', [QrImageController::class, 'desk'])->name('qr.desk.image');

/*
|--------------------------------------------------------------------------
| Auth-required QR routes (Admin + Staff only)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureCanUseAssetQr::class])->group(function () {
    Route::get('/a/{asset:qr_token}', ScanAssetPage::class)->name('qr.asset');
    Route::get('/qr/asset/{asset:qr_token}.svg', [QrImageController::class, 'asset'])->name('qr.asset.image');
});

/*
|--------------------------------------------------------------------------
| Print routes (auth + Admin/Staff)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureCanUseAssetQr::class])->group(function () {
    Route::get('/print/desk/{desk}', [QrPrintController::class, 'desk'])->name('qr.print.desk');
    Route::get('/print/asset/{asset}', [QrPrintController::class, 'asset'])->name('qr.print.asset');
    Route::get('/print/desks', [QrPrintController::class, 'desks'])->name('qr.print.desks');
    Route::get('/print/assets', [QrPrintController::class, 'assets'])->name('qr.print.assets');
});

/*
|--------------------------------------------------------------------------
| Web auth (staff / admin — separate from Filament /admin)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('qr.login');
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('qr.login');
})->middleware('auth')->name('qr.logout');

// Fallback: redirect /d root to login (for bookmarks)
Route::get('/d', function () {
    return redirect()->route('qr.login');
})->name('qr.desk.home');
