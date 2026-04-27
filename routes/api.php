<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- استيراد الـ Controllers الأساسية (العامة) ---
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\DashboardController;

// --- استيراد الـ Controllers الخاصة بالنظام المالي (شونة الذهب) ---
use App\Http\Controllers\Api\WorkerController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ExpenseCategoryController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\ReportController; // تمت إضافة متحكم التقارير

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// --- المسارات العامة (Public Routes) ---
Route::post('/login', [AuthController::class, 'login']);

// --- المسارات المحمية (Protected Routes) ---
Route::middleware('auth:sanctum')->group(function () {

    // 1. لوحة التحكم (الإحصائيات)
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);

    // 2. إدارة النسخ الاحتياطي
    Route::prefix('backups')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->middleware('can:backup.view');
        Route::post('/', [BackupController::class, 'store'])->middleware('can:backup.create');
        Route::get('/download', [BackupController::class, 'download'])->middleware('can:backup.download');
        Route::delete('/', [BackupController::class, 'destroy'])->middleware('can:backup.delete');
    });

    // 3. إدارة المستخدمين والأدوار
    Route::apiResource('users', UserController::class);
    Route::get('roles/permissions', [RoleController::class, 'getAllPermissions'])->name('roles.permissions');
    Route::apiResource('roles', RoleController::class);

    // ====================================================================
    // مسارات النظام المالي الجديد (شونة الذهب / دفتر الأستاذ)
    // ====================================================================

    // 4. العمال (العملاء/أصحاب الذهب/المستدينين)
    Route::apiResource('workers', WorkerController::class);

    // 5. الحسابات (الخزينة والبنك)
    Route::apiResource('accounts', AccountController::class);

    // 6. تصنيفات المصروفات
    Route::apiResource('expense-categories', ExpenseCategoryController::class);

    // 7. الحركات المالية (الصرف والقبض - Payment & Receipt)
    Route::prefix('transactions')->name('transactions.')->group(function () {
        // العرض والحذف
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
        Route::delete('/{transaction}', [TransactionController::class, 'destroy'])->name('destroy');

        // عمليات الصرف (Payments) - خروج نقدية (سلفة لعامل، أو مصروف تشغيلي)
        Route::post('/payment', [TransactionController::class, 'storePayment'])->name('storePayment');
        Route::put('/payment/{transaction}', [TransactionController::class, 'updatePayment'])->name('updatePayment');

        // عمليات الإيراد/القبض (Receipts) - دخول نقدية (سداد من عامل، أو توريد ذهب كإيراد لحسابه)
        Route::post('/receipt', [TransactionController::class, 'storeReceipt'])->name('storeReceipt');
        Route::put('/receipt/{transaction}', [TransactionController::class, 'updateReceipt'])->name('updateReceipt');
    });

    // 8. التقارير المالية (Financial Reports)
    Route::prefix('reports')->name('reports.')->group(function () {
        // كشف حساب عامل
        Route::get('/worker-statement', [ReportController::class, 'workerStatement'])->name('workerStatement');

        // كشف حساب خزينة/بنك
        Route::get('/account-statement', [ReportController::class, 'accountStatement'])->name('accountStatement');

        // تقرير المصروفات
        Route::get('/expenses', [ReportController::class, 'expensesReport'])->name('expenses');

        // تقرير الأرصدة والمركز المالي
        Route::get('/global-balances', [ReportController::class, 'globalBalances'])->name('globalBalances');
    });

    // ====================================================================

    // 9. بيانات المستخدم الحالي وتسجيل الخروج
    Route::get('/user', function (Request $request) {
        $user = $request->user()->load('roles:id,name', 'roles.permissions:id,name');
        return response()->json($user);
    });
    Route::post('/logout', [AuthController::class, 'logout']);

});
