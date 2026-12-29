<?php

use App\Http\Controllers\Owner\ApplicationController as A;
use App\Http\Controllers\Owner\BillingController as B;
use App\Http\Controllers\Owner\CheckoutController as CO;
use App\Http\Controllers\Owner\DashboardController as D;
use App\Http\Controllers\Owner\DepositController as DP;
use App\Http\Controllers\Owner\DocumentController as DC;
use App\Http\Controllers\Owner\ExtraController as X;
use App\Http\Controllers\Owner\FinanceController as FIN;
use App\Http\Controllers\Owner\FormController as FM;
use App\Http\Controllers\Owner\InventoryController as IV;
use App\Http\Controllers\Owner\MaintenanceController as MT;
use App\Http\Controllers\Owner\ReportController as RP;
use App\Http\Controllers\Owner\RoomController as R;
use App\Http\Controllers\Owner\TenantController as T;
use App\Http\Controllers\Owner\WaitlistController as W;
use App\Http\Controllers\Owner\WhatsappController as WA;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureRole::class . ':owner,admin'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {

        // Dashboard
        Route::get('/', [D::class, 'index'])->name('dashboard');

        // Kamar & Lantai
        Route::get('kamar-lantai', [R::class, 'index'])->name('rooms');
        Route::post('kamar-lantai/lantai', [R::class, 'storeFloor'])->name('floors.store');
        Route::put('kamar-lantai/lantai/{floor}', [R::class, 'updateFloor'])->name('floors.update');
        Route::delete('kamar-lantai/lantai/{floor}', [R::class, 'destroyFloor'])->name('floors.destroy');
        Route::post('kamar-lantai/tipe', [R::class, 'storeType'])->name('types.store');
        Route::put('kamar-lantai/tipe/{type}', [R::class, 'updateType'])->name('types.update');
        Route::delete('kamar-lantai/tipe/{type}', [R::class, 'destroyType'])->name('types.destroy');
        Route::post('kamar-lantai/kamar', [R::class, 'storeRoom'])->name('rooms.store');
        Route::get('kamar-lantai/kamar/{room}', [R::class, 'show'])->name('rooms.show');
        Route::put('kamar-lantai/kamar/{room}', [R::class, 'updateRoom'])->name('rooms.update');
        Route::delete('kamar-lantai/kamar/{room}', [R::class, 'destroyRoom'])->name('rooms.destroy');
        Route::post('kamar-lantai/kamar/{room}/status', [R::class, 'status'])->name('rooms.status');

        // Penghuni & Alumni
        Route::get('penghuni', [T::class, 'index'])->name('tenants');
        Route::get('penghuni/tambah', [T::class, 'create'])->name('tenants.create');
        Route::post('penghuni', [T::class, 'store'])->name('tenants.store');
        Route::post('penghuni/alumni', [T::class, 'storeAlumni'])->name('tenants.alumni.store');
        Route::put('penghuni/alumni/{rental}', [T::class, 'updateAlumni'])->name('tenants.alumni.update');
        Route::delete('penghuni/alumni/{rental}', [T::class, 'destroyAlumni'])->name('tenants.alumni.destroy');
        Route::get('penghuni/{tenant}', [T::class, 'show'])->name('tenants.show');
        Route::get('penghuni/{tenant}/edit', [T::class, 'edit'])->name('tenants.edit');
        Route::put('penghuni/{tenant}', [T::class, 'update'])->name('tenants.update');
        Route::get('sewa/{rental}/alih-penghuni', [T::class, 'handoverForm'])->name('rentals.handover.form');
        Route::post('sewa/{rental}/alih-penghuni', [T::class, 'handover'])->name('rentals.handover');
        Route::post('sewa/{rental}/tautan-pengganti', [\App\Http\Controllers\Owner\HandoverInvitationController::class, 'store'])->name('rentals.handover.invite');
        Route::delete('tautan-pengganti/{invitation}', [\App\Http\Controllers\Owner\HandoverInvitationController::class, 'revoke'])->name('rentals.handover.revoke');
        Route::post('penghuni/{tenant}/akhiri-sewa', [T::class, 'endRental'])->name('tenants.end');
        Route::post('penghuni/{tenant}/akun', [T::class, 'invitation'])->name('tenants.invitation');
        Route::get('penghuni/{tenant}/identitas', [T::class, 'idDocument'])->name('tenants.id');
        Route::get('penghuni/{tenant}/formulir-lama', [T::class, 'legacyFormDocument'])->name('tenants.legacy_form');
        Route::get('penghuni/{tenant}/formulir', [FM::class, 'tenant'])->middleware('throttle:20,1,document-form')->name('tenants.form');

        // Pengajuan Sewa & Daftar Tunggu
        Route::get('pengajuan-sewa', [A::class, 'index'])->name('applications');
        Route::get('pengajuan-sewa/{application}', [A::class, 'show'])->name('applications.show');
        Route::post('pengajuan-sewa/{application}/setujui', [A::class, 'approve'])->name('applications.approve');
        Route::post('pengajuan-sewa/{application}/tolak', [A::class, 'reject'])->name('applications.reject');
        Route::post('pengajuan-sewa/{application}/tautan-aktivasi', [A::class, 'invitation'])->name('applications.invitation');
        Route::post('pengajuan-sewa/{application}/mulai-sewa', [A::class, 'checkIn'])->name('applications.checkin');
        Route::get('pengajuan-sewa/{application}/identitas', [A::class, 'idDocument'])->name('applications.id');
        Route::get('pengajuan-sewa/{application}/identitas-2', [A::class, 'idDocument2'])->name('applications.id2');
        Route::get('pengajuan-sewa/{application}/formulir', [FM::class, 'application'])->middleware('throttle:20,1,document-form')->name('applications.form');
        Route::delete('pengajuan-sewa/{application}', [A::class, 'destroy'])->name('applications.destroy');

        Route::get('daftar-tunggu', [W::class, 'index'])->name('waitlist');
        Route::post('daftar-tunggu/{entry}/status', [W::class, 'status'])->name('waitlist.status');
        Route::delete('daftar-tunggu/{entry}', [W::class, 'destroy'])->name('waitlist.destroy');

        // Tagihan & Pembayaran
        Route::get('tagihan-pembayaran', [B::class, 'index'])->name('billing');
        Route::post('tagihan/{invoice}/bayar', [B::class, 'pay'])->name('billing.pay');
        Route::post('tagihan/{invoice}/batalkan', [B::class, 'void'])->name('billing.void');
        Route::post('tagihan/{invoice}/kirim/{kind}', [B::class, 'send'])
            ->whereIn('kind', ['reminder', 'due', 'overdue', 'receipt'])
            ->name('billing.send');
        Route::post('pembayaran/{payment}/batalkan', [B::class, 'voidPayment'])->name('payments.void');

        // Keuangan
        Route::get('keuangan', [FIN::class, 'index'])->name('finance');
        Route::post('keuangan/pengeluaran', [FIN::class, 'storeExpense'])->name('expenses.store');
        Route::put('keuangan/pengeluaran/{expense}', [FIN::class, 'updateExpense'])->name('expenses.update');
        Route::post('keuangan/pengeluaran/{expense}/batalkan', [FIN::class, 'voidExpense'])->name('expenses.void');
        Route::get('keuangan/pengeluaran/{expense}/struk', [FIN::class, 'expenseFile'])->name('expenses.file');
        Route::put('keuangan/pembayaran/{payment}', [FIN::class, 'updatePayment'])->name('payments.update');
        Route::post('keuangan/saldo-awal', [FIN::class, 'opening'])->name('finance.opening');

        // Deposit & Checkout
        Route::get('deposit', [DP::class, 'index'])->name('deposits');
        Route::post('penghuni/{tenant}/keluar', [CO::class, 'start'])->name('checkout.start');
        Route::get('keluar/{checkout}', [CO::class, 'show'])->name('checkout.show');
        Route::get('keluar/{checkout}/pdf', [CO::class, 'download'])->middleware('throttle:12,1,document-checkout')->name('checkout.pdf');
        Route::put('keluar/{checkout}/pemeriksaan', [CO::class, 'inspection'])->name('checkout.inspection');
        Route::get('keluar/{checkout}/foto/{index}', [CO::class, 'photo'])->whereNumber('index')->name('checkout.photo');
        Route::post('keluar/{checkout}/kerusakan', [CO::class, 'addDamage'])->name('checkout.damage.add');
        Route::post('keluar/{checkout}/kerusakan/tiket', [CO::class, 'importTickets'])->name('checkout.damage.tickets');
        Route::delete('keluar/{checkout}/kerusakan/{damage}', [CO::class, 'removeDamage'])->name('checkout.damage.remove');
        Route::post('keluar/{checkout}/selesai', [CO::class, 'finalize'])->name('checkout.finalize');
        Route::post('keluar/{checkout}/batal', [CO::class, 'cancel'])->name('checkout.cancel');
        Route::post('keluar/{checkout}/kirim', [CO::class, 'send'])->name('checkout.send');

        // Laporan & Dokumen
        Route::get('laporan', [RP::class, 'show'])->name('reports');
        Route::get('laporan/cetak', [RP::class, 'print'])->middleware('throttle:12,1,document-report')->name('reports.print');
        Route::get('laporan/excel', [RP::class, 'excel'])->name('reports.excel');
        Route::get('dokumen-kuitansi', [DC::class, 'index'])->name('documents');
        Route::get('dokumen-kuitansi/excel', [DC::class, 'excel'])->middleware('throttle:6,1,document-excel')->name('documents.excel');
        Route::get('dokumen-kuitansi/arsip', [DC::class, 'archive'])->middleware([EnsureRole::class . ':owner', 'throttle:2,1,document-archive'])->name('documents.archive');
        Route::put('dokumen-kuitansi/{payment}/catatan', [DC::class, 'updateNote'])->name('documents.note');
        Route::delete('dokumen-kuitansi/{payment}', [DC::class, 'destroy'])->name('documents.destroy');

        // Pemeliharaan
        Route::get('pemeliharaan', [MT::class, 'index'])->name('maintenance');
        Route::post('pemeliharaan', [MT::class, 'store'])->name('maintenance.store');
        Route::get('pemeliharaan/{record}', [MT::class, 'show'])->name('maintenance.show');
        Route::put('pemeliharaan/{record}', [MT::class, 'update'])->name('maintenance.update');
        Route::post('pemeliharaan/{record}/status/{to}', [MT::class, 'transition'])
            ->whereIn('to', ['start', 'complete', 'cancel'])
            ->name('maintenance.transition');
        Route::post('pemeliharaan/{record}/biaya', [MT::class, 'cost'])->name('maintenance.cost');
        Route::post('pemeliharaan/{record}/foto', [MT::class, 'addPhoto'])->name('maintenance.photos');
        Route::get('pemeliharaan/{record}/foto/{index}', [MT::class, 'photoFile'])->whereNumber('index')->name('maintenance.photo');
        Route::post('pemeliharaan/{record}/barang', [MT::class, 'useItem'])->name('maintenance.use');
        Route::delete('pemeliharaan/{record}', [MT::class, 'destroy'])->name('maintenance.destroy');

        // Persediaan Barang
        Route::get('persediaan-barang', [IV::class, 'index'])->name('inventory');
        Route::post('persediaan-barang', [IV::class, 'store'])->name('inventory.store');
        Route::get('persediaan-barang/{item}', [IV::class, 'show'])->name('inventory.show');
        Route::put('persediaan-barang/{item}', [IV::class, 'update'])->name('inventory.update');
        Route::post('persediaan-barang/{item}/masuk', [IV::class, 'stockIn'])->name('inventory.in');
        Route::post('persediaan-barang/{item}/keluar', [IV::class, 'stockOut'])->name('inventory.out');
        Route::delete('persediaan-barang/{item}', [IV::class, 'destroy'])->name('inventory.destroy');
        Route::post('persediaan-barang/{item}/aktifkan', [IV::class, 'restore'])->name('inventory.restore');
        Route::post('persediaan-barang/{item}/sesuaikan', [IV::class, 'adjust'])->name('inventory.adjust');

        // Pengiriman WhatsApp & Broadcast Pengumuman
        Route::get('pengiriman-whatsapp', [WA::class, 'show'])->name('whatsapp');
        Route::put('pengiriman-whatsapp', [WA::class, 'update'])->name('whatsapp.update');
        Route::post('pengiriman-whatsapp/uji', [WA::class, 'test'])->name('whatsapp.test');

        // Formulir & Pengaturan
        Route::get('formulir', [FM::class, 'settings'])->name('form.settings');
        Route::post('formulir', [FM::class, 'save'])->name('form.save');
        Route::get('pengaturan', [X::class, 'settings'])->name('settings');
        Route::post('pengaturan/media', [X::class, 'uploadMedia'])->name('settings.media');
        Route::delete('pengaturan/media/{slot}', [X::class, 'deleteMedia'])->name('settings.media.delete');
    });