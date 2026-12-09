<?php

use App\Http\Controllers\Auth\AuthenticateUsingPasskeyController;
use App\Http\Controllers\Auth\UAppAuthController;
use App\Http\Controllers\ComputerUsageExportController;
use App\Http\Controllers\Inspection\StartRoomInspectionController;
use App\Http\Controllers\QrImageController;
use App\Http\Controllers\QrPrintController;
use App\Http\Controllers\QrPrintOptionsController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RoomExcelExportController;
use App\Http\Middleware\EnsureCanUseAssetQr;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\PasskeySettingsPage;
use App\Livewire\Inspection\RoomInspectionDeskPage;
use App\Livewire\Inspection\RoomInspectionFacilityPage;
use App\Livewire\Inspection\RoomInspectionSessionPage;
use App\Livewire\Qr\ScanAssetPage;
use App\Livewire\Qr\ScanDeskPage;
use App\Livewire\Qr\ScanEquipmentPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPasskeys\Http\Controllers\GeneratePasskeyAuthenticationOptionsController;

Route::prefix('passkeys')->group(function () {
    Route::get(
        'authentication-options',
        GeneratePasskeyAuthenticationOptionsController::class,
    )->name('passkeys.authentication_options');

    Route::post('authenticate', AuthenticateUsingPasskeyController::class)
        ->name('passkeys.login');
});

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

// Equipment QR — public read-only view; staff/admin get management controls
Route::get('/e/{equipment:qr_token}', ScanEquipmentPage::class)->name('qr.equipment');
Route::get('/qr/equipment/{equipment:qr_token}.svg', [QrImageController::class, 'equipment'])->name('qr.equipment.image');

/*
|--------------------------------------------------------------------------
| Auth-required QR routes (Admin + Staff only)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureCanUseAssetQr::class])->group(function () {
    Route::get('/account/passkeys', PasskeySettingsPage::class)->name('qr.passkeys');
    Route::get('/a/{asset:qr_token}', ScanAssetPage::class)->name('qr.asset');
    Route::get('/qr/asset/{asset:qr_token}.svg', [QrImageController::class, 'asset'])->name('qr.asset.image');

    Route::get('/inspect/rooms/{room}/start', StartRoomInspectionController::class)->name('inspection.start');
    Route::get('/inspect/sessions/{roomInspection}', RoomInspectionSessionPage::class)->name('inspection.session');
    Route::get('/inspect/sessions/{roomInspection}/desks/{desk}', RoomInspectionDeskPage::class)->name('inspection.desk');
    Route::get('/inspect/sessions/{roomInspection}/facilities', RoomInspectionFacilityPage::class)->name('inspection.facilities');
});

/*
|--------------------------------------------------------------------------
| Print routes (auth + Admin/Staff)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/admin/reports/desk-readiness/pdf', [ReportExportController::class, 'deskReadiness'])
        ->name('admin.reports.desk-readiness.pdf');

    Route::get('/admin/reports/room-inspection/pdf', [ReportExportController::class, 'roomInspection'])
        ->name('admin.reports.room-inspection.pdf');

    Route::get('/admin/rooms/export-excel', RoomExcelExportController::class)
        ->name('admin.rooms.export-excel');

    Route::get('/admin/reports/computer-usage/excel', ComputerUsageExportController::class)
        ->name('admin.reports.computer-usage.excel');
});

Route::middleware(['auth', EnsureCanUseAssetQr::class])->group(function () {
    Route::get('/print/options/asset/{asset}', [QrPrintOptionsController::class, 'asset'])
        ->name('qr.print.options.asset');
    Route::get('/print/options/desk/{desk}', [QrPrintOptionsController::class, 'desk'])
        ->name('qr.print.options.desk');
    Route::get('/print/desk/{desk}', [QrPrintController::class, 'desk'])->name('qr.print.desk');
    Route::get('/print/asset/{asset}', [QrPrintController::class, 'asset'])->name('qr.print.asset');
    Route::get('/print/desks', [QrPrintController::class, 'desks'])->name('qr.print.desks');
    Route::get('/print/assets', [QrPrintController::class, 'assets'])->name('qr.print.assets');
    Route::get('/print/equipment/{equipment}', [QrPrintController::class, 'equipment'])
        ->whereNumber('equipment')
        ->name('qr.print.equipment');
    Route::get('/print/equipment', [QrPrintController::class, 'equipmentList'])->name('qr.print.equipment.list');
});

/*
|--------------------------------------------------------------------------
| Web auth (staff / admin — separate from Filament /admin)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('qr.login');
    Route::get('/auth/uapp/redirect', [UAppAuthController::class, 'redirect'])->name('auth.uapp.redirect');
    Route::get('/auth/uapp/callback', [UAppAuthController::class, 'callback'])->name('auth.uapp.callback');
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
