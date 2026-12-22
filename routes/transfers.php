<?php

use App\Http\Controllers\TransferProofController;
use App\Http\Controllers\Owner\PaymentSettingsController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForcePasswordChange;
use Illuminate\Support\Facades\Route;

$protected = ['web', 'auth'];
if (class_exists(ForcePasswordChange::class)) {
    $protected[] = ForcePasswordChange::class;
}
Route::middleware($protected)->group(function () {
    Route::middleware(EnsureRole::class.':owner')->group(function () {
        Route::get('/owner/pengaturan/pembayaran', [PaymentSettingsController::class, 'show'])->name('owner.payment-settings');
        Route::put('/owner/pengaturan/pembayaran/rekening', [PaymentSettingsController::class, 'bank'])
            ->middleware('throttle:6,1')->name('owner.payment-settings.bank');
        Route::put('/owner/pengaturan/pembayaran/notifikasi', [PaymentSettingsController::class, 'notifications'])
            ->name('owner.payment-settings.notifications');
    });
    Route::post('/penghuni/transfer/{invoice}', [TransferProofController::class, 'store'])
        ->middleware([EnsureRole::class.':tenant', 'throttle:6,1'])->name('tenant.transfer.store');
    Route::post('/owner/transfer/{proof}/periksa', [TransferProofController::class, 'review'])
        ->middleware(EnsureRole::class.':owner,admin')->name('owner.transfer.review');
    Route::get('/berkas/bukti-transfer/{proof}', [TransferProofController::class, 'show'])
        ->middleware(EnsureRole::class.':owner,admin,tenant')->name('transfer.show');
});
