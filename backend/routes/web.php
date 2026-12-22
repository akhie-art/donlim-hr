<?php

use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\CertificateTemplateBuilderController;
use App\Http\Controllers\Admin\PemberkasanMcuController;
use App\Http\Controllers\Admin\PsikotesBuilderController;
use App\Http\Controllers\Admin\UjianBuilderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\HasilUjianPdfController;
use App\Http\Controllers\PublicTrainingController;
use App\Http\Controllers\UjianSayaController;
use App\Http\Controllers\UjianTokenQuickController;
use App\Livewire\Karyawan\Dashboard;
use App\Livewire\Karyawan\PengajuanTraining;
use App\Services\KaryawanImportService;
use App\Services\SoalImportService;
use App\Services\UserImportService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Language Switcher (Indonesia & Mandarin)
|--------------------------------------------------------------------------
*/
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['id', 'zh_CN'], true)) {
        session()->put('locale', $locale);
        cookie()->queue(cookie()->forever('filament_language_switch_locale', $locale));
    }

    return redirect()->back();
})->name('lang.switch');

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/', [PublicTrainingController::class, 'index'])->name('welcome');
    Route::post('/training-requests', [PublicTrainingController::class, 'storeTraining'])->name('public.training.store');
    Route::post('/room-bookings', [PublicTrainingController::class, 'storeRoom'])->name('public.room.store');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest:web,karyawan')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:web,karyawan')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Portal Karyawan (Full Livewire & Tailwind CSS)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:karyawan')->prefix('karyawan')->name('karyawan.')->group(function () {
    Route::redirect('/', '/karyawan/dashboard');

    // Dashboard Karyawan
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    // Ujian CBT Karyawan (Livewire)
    Route::get('/ujian', [UjianSayaController::class, 'index'])->name('ujian.index');
    Route::post('/ujian/{ujian}/mulai', [UjianSayaController::class, 'mulai'])->name('ujian.mulai');
    Route::get('/pengerjaan/{hasilUjian}', [UjianSayaController::class, 'kerjakan'])->name('ujian.kerjakan');
    Route::post('/pengerjaan/{hasilUjian}/jawab', [UjianSayaController::class, 'jawab'])->name('ujian.jawab');
    Route::post('/pengerjaan/{hasilUjian}/selesai', [UjianSayaController::class, 'selesai'])->name('ujian.selesai');
    Route::get('/pengerjaan/{hasilUjian}/hasil', [UjianSayaController::class, 'hasil'])->name('ujian.hasil');

    // Pengajuan Training Karyawan (Livewire)
    Route::get('/training', PengajuanTraining::class)->name('training.index');
    Route::get('/training/ajukan', PengajuanTraining::class)->name('training.create');
});

/*
|--------------------------------------------------------------------------
| Admin Panel Endpoints (Filament)
|--------------------------------------------------------------------------
*/
// Endpoint JSON Events untuk Kalender Jadwal di Filament Admin
Route::get('/admin/calendar-training/events', [CalendarController::class, 'events'])
    ->name('training.calendar.events')
    ->middleware('auth:web');

Route::post('/admin/calendar-training/store', [CalendarController::class, 'store'])
    ->name('training.calendar.store')
    ->middleware('auth:web');

Route::post('/admin/calendar-training/approve/{trainingRequest}', [CalendarController::class, 'approve'])
    ->name('training.calendar.approve')
    ->middleware('auth:web');

Route::post('/admin/calendar-training/reject/{trainingRequest}', [CalendarController::class, 'reject'])
    ->name('training.calendar.reject')
    ->middleware('auth:web');

// Endpoint React Exam Builder (Buat & Edit Ujian di Filament Admin)
Route::middleware('auth:web')->prefix('admin/ujians-builder')->name('admin.ujians-builder.')->group(function () {
    Route::get('/bank-soal', [UjianBuilderController::class, 'bankSoal'])->name('bank-soal');
    Route::post('/', [UjianBuilderController::class, 'store'])->name('store');
    Route::put('/{ujian}', [UjianBuilderController::class, 'update'])->name('update');
});

// Endpoint React Psikotes Builder (Tabel psikotes terpisah)
Route::middleware('auth:web')->prefix('admin/profile')->name('admin.profile.')->group(function () {
    Route::put('/update-info', [AdminProfileController::class, 'updateInfo'])->name('update-info');
    Route::put('/update-password', [AdminProfileController::class, 'updatePassword'])->name('update-password');
});

Route::middleware('auth:web')->prefix('admin/psikotes-builder')->name('admin.psikotes-builder.')->group(function () {
    Route::get('/templates', [PsikotesBuilderController::class, 'templates'])->name('templates');
    Route::post('/import-excel', [PsikotesBuilderController::class, 'importExcel'])->name('import-excel');
    Route::post('/', [PsikotesBuilderController::class, 'store'])->name('store');
    Route::put('/{psikotes}', [PsikotesBuilderController::class, 'update'])->name('update');
});

// Endpoint React Certificate Template Visual Builder
Route::middleware('auth:web')->prefix('admin/certificate-templates-builder')->name('admin.certificate-templates-builder.')->group(function () {
    Route::post('/', [CertificateTemplateBuilderController::class, 'store'])->name('store');
    Route::post('/{certificateTemplate}', [CertificateTemplateBuilderController::class, 'update'])->name('update');
});

// Endpoint React Editor Pemberkasan & MCU
Route::middleware('auth:web')->prefix('admin/pemberkasan-mcus-editor')->name('admin.pemberkasan-mcus-editor.')->group(function () {
    Route::post('/{pemberkasanMcu}', [PemberkasanMcuController::class, 'update'])->name('update');
});

// Endpoint Download Offering Letter PDF & Rekap PDF
Route::get('/admin/offerings-export/pdf', [\App\Http\Controllers\Admin\OfferingLetterPdfController::class, 'exportList'])
    ->name('admin.offerings.export-pdf')
    ->middleware('auth:web');
Route::get('/admin/offerings/{offering}/pdf', [\App\Http\Controllers\Admin\OfferingLetterPdfController::class, 'download'])
    ->name('admin.offerings.pdf')
    ->middleware('auth:web');

// Endpoint Chat Antar Admin (HTTP Polling, kompatibel dengan cPanel Shared Hosting)
Route::middleware('auth:web')->prefix('admin/chat-api')->name('admin.chat-api.')->group(function () {
    Route::get('/unread-count', [\App\Http\Controllers\Admin\AdminChatController::class, 'unreadCount'])->name('unread-count');
    Route::get('/bootstrap', [\App\Http\Controllers\Admin\AdminChatController::class, 'bootstrap'])->name('bootstrap');
    Route::get('/rooms/{room}/messages', [\App\Http\Controllers\Admin\AdminChatController::class, 'messages'])->name('messages');
    Route::post('/rooms/{room}/messages', [\App\Http\Controllers\Admin\AdminChatController::class, 'storeMessage'])->name('store-message');
    Route::get('/messages/{message}/attachment', [\App\Http\Controllers\Admin\AdminChatController::class, 'downloadAttachment'])->name('attachment');
    Route::get('/messages/{message}/preview', [\App\Http\Controllers\Admin\AdminChatController::class, 'previewAttachment'])->name('preview');
    Route::post('/messages/{message}/react', [\App\Http\Controllers\Admin\AdminChatController::class, 'react'])->name('react');
    Route::post('/messages/{message}/star', [\App\Http\Controllers\Admin\AdminChatController::class, 'toggleStar'])->name('star');
    Route::post('/messages/{message}/pin', [\App\Http\Controllers\Admin\AdminChatController::class, 'togglePin'])->name('pin');
    Route::post('/messages/{message}/forward', [\App\Http\Controllers\Admin\AdminChatController::class, 'forward'])->name('forward');
    Route::post('/messages/{message}/reply-privately', [\App\Http\Controllers\Admin\AdminChatController::class, 'replyPrivately'])->name('reply-privately');
    Route::delete('/messages/{message}', [\App\Http\Controllers\Admin\AdminChatController::class, 'destroyMessage'])->name('destroy-message');
    Route::post('/messages/bulk-delete', [\App\Http\Controllers\Admin\AdminChatController::class, 'bulkDelete'])->name('bulk-delete');
    Route::post('/messages/bulk-forward', [\App\Http\Controllers\Admin\AdminChatController::class, 'bulkForward'])->name('bulk-forward');
    Route::post('/dm', [\App\Http\Controllers\Admin\AdminChatController::class, 'startDm'])->name('start-dm');
    Route::post('/channels', [\App\Http\Controllers\Admin\AdminChatController::class, 'createChannel'])->name('create-channel');
});

// Endpoint Unduh Template Import Soal (Excel & Word)
Route::get('/admin/soals/template/{format}', function (string $format) {
    return SoalImportService::downloadTemplate($format);
})->name('admin.soals.template')->middleware('auth:web');

// Endpoint Unduh Template Import User Accounts (Excel)
Route::get('/admin/users/template', function () {
    return UserImportService::downloadTemplate();
})->name('admin.users.template')->middleware('auth:web');

// Endpoint Unduh Template Import Data Karyawan (Excel)
Route::get('/admin/karyawans/template', function () {
    return KaryawanImportService::downloadTemplate();
})->name('admin.karyawans.template')->middleware('auth:web');

// Endpoint Buat Token Cepat dari Modal Filament Admin
Route::post('/admin/ujian-tokens/quick-store', [UjianTokenQuickController::class, 'store'])
    ->name('admin.ujian-tokens.quick-store')
    ->middleware('auth:web');

// Endpoint Unduh PDF Hasil Ujian & Rekapitulasi (Admin & Karyawan)
Route::get('/admin/hasil-ujians/{hasilUjian}/pdf', [HasilUjianPdfController::class, 'downloadSingle'])
    ->name('admin.hasil-ujians.pdf')
    ->middleware('auth:web,karyawan');

Route::get('/admin/hasil-ujians-rekap/pdf', [HasilUjianPdfController::class, 'downloadRekap'])
    ->name('admin.hasil-ujians.rekap-pdf')
    ->middleware('auth:web');
