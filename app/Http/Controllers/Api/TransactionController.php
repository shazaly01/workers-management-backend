<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Http\Resources\Api\TransactionResource;
use App\Services\TransactionService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TransactionController extends Controller
{
    public function index(\Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Transaction::class);

        // 1. بدء الاستعلام مع جلب العلاقات
        $query = Transaction::with(['account', 'worker', 'expenseCategory']);

        // 2. تطبيق فلتر نوع الحركة (قبض / صرف)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // 3. تطبيق فلتر التاريخ (من)
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        // 4. تطبيق فلتر التاريخ (إلى)
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // 5. تطبيق فلتر البحث السريع (في الملاحظات أو المبلغ)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                  ->orWhere('total_amount', 'like', "%{$search}%");
            });
        }

        // 6. جلب البيانات مقسمة لصفحات (15 سجل في الصفحة افتراضياً) بدلاً من get()
        $transactions = $query->latest()->paginate($request->integer('per_page', 15));

        return TransactionResource::collection($transactions);
    }

    public function show(Transaction $transaction): TransactionResource
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['account', 'worker', 'expenseCategory']);

        return new TransactionResource($transaction);
    }

    /**
     * تسجيل حركة صرف (من الخزينة/البنك)
     */
    public function storePayment(StorePaymentRequest $request, TransactionService $service): TransactionResource
    {
        // توجيه الصلاحية بناءً على نوع الصرف
        if ($request->filled('expense_category_id')) {
            Gate::authorize('createExpense', Transaction::class);
        } else {
            Gate::authorize('createLoan', Transaction::class);
        }

        $transaction = $service->processPayment($request->validated());
        $transaction->load(['account', 'worker', 'expenseCategory']);

        return new TransactionResource($transaction);
    }

    /**
     * تسجيل حركة إيراد/قبض (إلى الخزينة/البنك)
     */
    public function storeReceipt(StoreReceiptRequest $request, TransactionService $service): TransactionResource
    {
        Gate::authorize('createGoldPurchase', Transaction::class);

        $transaction = $service->processReceipt($request->validated());
        $transaction->load(['account', 'worker']);

        return new TransactionResource($transaction);
    }

    /**
     * تعديل حركة صرف
     */
    public function updatePayment(UpdatePaymentRequest $request, Transaction $transaction, TransactionService $service): TransactionResource
    {
        Gate::authorize('update', $transaction);

        $updatedTransaction = $service->updateTransaction($transaction, $request->validated());
        $updatedTransaction->load(['account', 'worker', 'expenseCategory']);

        return new TransactionResource($updatedTransaction);
    }

    /**
     * تعديل حركة إيراد/قبض
     */
    public function updateReceipt(UpdateReceiptRequest $request, Transaction $transaction, TransactionService $service): TransactionResource
    {
        Gate::authorize('update', $transaction);

        $updatedTransaction = $service->updateTransaction($transaction, $request->validated());
        $updatedTransaction->load(['account', 'worker']);

        return new TransactionResource($updatedTransaction);
    }

    /**
     * حذف حركة مالية
     */
    public function destroy(Transaction $transaction): Response
    {
        Gate::authorize('delete', $transaction);

        // ملاحظة محاسبية: الحذف هنا Soft Delete ولن يعكس الأرصدة تلقائياً.
        // في الأنظمة المتقدمة يجب عمل Reverse Transaction، ولكن حسب متطلباتنا الحالية وفرنا المرونة للمالك.
        $transaction->delete();

        return response()->noContent();
    }
}
