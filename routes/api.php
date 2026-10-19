<?php

use App\Http\Controllers\Agent\AgentController;
use App\Http\Middleware\AuthenticateAgent;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SRU Asset Agent API
|--------------------------------------------------------------------------
|
| ใช้โดยโปรแกรม agent บนเครื่องคอมพิวเตอร์ — ยืนยันตัวด้วย enrollment key (ครั้งแรก)
| และ Bearer token ประจำเครื่องหลังจากนั้น
|
*/

Route::prefix('agent/v1')
    ->name('agent.')
    ->middleware('throttle:agent')
    ->group(function () {
        Route::post('enroll', [AgentController::class, 'enroll'])->name('enroll');

        Route::middleware(AuthenticateAgent::class)->group(function () {
            Route::post('heartbeat', [AgentController::class, 'heartbeat'])->name('heartbeat');
            Route::put('specs', [AgentController::class, 'specs'])->name('specs');
            Route::put('software', [AgentController::class, 'software'])->name('software');
            Route::get('commands', [AgentController::class, 'commands'])->name('commands');
            Route::put('asset-code', [AgentController::class, 'assetCode'])->name('asset-code');
            Route::post('commands/{command}/result', [AgentController::class, 'commandResult'])
                ->whereNumber('command')
                ->name('commands.result');
        });
    });
