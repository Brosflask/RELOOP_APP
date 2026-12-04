<?php

/*
| Admin routes. Shared file: Developer 1 owns admin user management and
| verification routes; Developer 4 owns the section below. Keep sections
| separate to avoid merge conflicts. Included from routes/web.php.
*/

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\DisputeController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\UserSuspensionController;
use App\Http\Controllers\Admin\VerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Developer 1: users, roles, verification (add here).
    Route::get('/', HomeController::class)->name('home');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/suspension', [UserSuspensionController::class, 'store'])->middleware('throttle:30,1')->name('users.suspend');
    Route::post('/users/{user}/email-verified', [UserController::class, 'confirmEmail'])->middleware('throttle:30,1')->name('users.email.confirm');
    Route::delete('/users/{user}/suspension', [UserSuspensionController::class, 'destroy'])->middleware('throttle:30,1')->name('users.reinstate');
    Route::post('/users/{user}/roles', [UserRoleController::class, 'store'])->middleware('throttle:30,1')->name('users.roles.store');
    Route::delete('/users/{user}/roles/{role}', [UserRoleController::class, 'destroy'])->middleware('throttle:30,1')->name('users.roles.destroy');

    Route::get('/verifications', [VerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{verification}', [VerificationController::class, 'show'])->name('verifications.show');
    Route::get('/verifications/{verification}/document', [VerificationController::class, 'document'])->name('verifications.document');
    Route::post('/verifications/{verification}/approve', [VerificationController::class, 'approve'])->middleware('throttle:30,1')->name('verifications.approve');
    Route::post('/verifications/{verification}/reject', [VerificationController::class, 'reject'])->middleware('throttle:30,1')->name('verifications.reject');
    Route::post('/verifications/{verification}/revoke', [VerificationController::class, 'revoke'])->middleware('throttle:30,1')->name('verifications.revoke');

    // Shared audit log (Developer 4).
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');

    // Developer 4: reports, transactions, complaints, disputes, reviews.
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/transactions.csv', [ReportController::class, 'exportTransactions'])->name('reports.transactions.export');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{payment}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transactions/{payment}/recheck', [TransactionController::class, 'recheck'])->middleware('throttle:20,1')->name('transactions.recheck');
    Route::post('/transactions/{payment}/acknowledge', [TransactionController::class, 'acknowledge'])->name('transactions.acknowledge');

    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::patch('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');

    Route::get('/disputes', [DisputeController::class, 'index'])->name('disputes.index');
    Route::post('/disputes/{order}/resolve', [DisputeController::class, 'resolve'])->name('disputes.resolve');

    Route::get('/reviews', [ReviewModerationController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}', [ReviewModerationController::class, 'update'])->name('reviews.update');
});
