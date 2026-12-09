<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DailyReportPdfController;
use App\Http\Controllers\DocumentUploadUrlController;
use App\Http\Controllers\FieldDailyReportPdfController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HousekeepingPlanReportPdfController;
use App\Http\Controllers\HsseMonthlyReportPdfController;
use App\Http\Controllers\MaintenanceHistoryPdfController;
use App\Http\Controllers\WorkOrderReportPdfController;
use App\Http\Controllers\WorkOrderSheetPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Health check untuk uptime monitor (DB, queue, storage).
Route::get('/health', HealthController::class)->name('health');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

// Lupa password: kirim tautan reset ke email lalu set password baru.
Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])
    ->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])
    ->middleware('throttle:6,1')
    ->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])
    ->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
    ->middleware('throttle:6,1')
    ->name('password.update');

// Undangan pengguna (invite-only): tautan bertanda tangan, sekali pakai.
Route::get('/invitation/{user}', [InvitationController::class, 'show'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('invitations.accept');
Route::post('/invitation/{user}', [InvitationController::class, 'store'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('invitations.store');

Route::middleware(['auth'])->group(function () {
    Route::post('/admin/documents/upload-url', DocumentUploadUrlController::class)
        ->name('documents.upload-url');

    Route::get('/admin/maintenance-histories/pdf', MaintenanceHistoryPdfController::class)
        ->name('maintenance-histories.pdf');

    Route::get('/admin/daily-report/pdf', DailyReportPdfController::class)
        ->name('daily-report.pdf');

    Route::get('/app/daily-report/pdf', FieldDailyReportPdfController::class)
        ->name('app.daily-report.pdf');

    Route::get('/housekeeping-plans/{plan}/report/pdf', HousekeepingPlanReportPdfController::class)
        ->name('housekeeping-plans.report.pdf');

    Route::get('/work-orders/{workOrder}/report/pdf', WorkOrderReportPdfController::class)
        ->name('work-orders.report.pdf');

    Route::get('/work-orders/{workOrder}/print/pdf', WorkOrderSheetPdfController::class)
        ->name('work-orders.print.pdf');

    Route::get('/hsse-inspections/{inspection}/report/pdf', HsseMonthlyReportPdfController::class)
        ->name('hsse-inspections.report.pdf');
});
