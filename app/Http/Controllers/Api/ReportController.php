<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Worker;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\ExpenseCategory;
use App\Http\Requests\Reports\WorkerStatementRequest;
use App\Http\Requests\Reports\AccountStatementRequest;
use App\Http\Requests\Reports\ExpenseReportRequest;
use App\Http\Resources\Api\Reports\StatementTransactionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * 1. تقرير: كشف حساب عامل (Worker Statement)
     */
    public function workerStatement(WorkerStatementRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Worker::class);
        Gate::authorize('viewAny', Transaction::class);

        $validated = $request->validated();
        $workerId = $validated['worker_id'];
        $fromDate = $validated['from_date'] ?? null;
        $toDate = $validated['to_date'] ?? null;

        $worker = Worker::findOrFail($workerId);
        $query = Transaction::where('worker_id', $workerId);
        $openingBalance = 0;

        if ($fromDate) {
            $previousReceipts = Transaction::where('worker_id', $workerId)
                ->where('type', 'receipt')
                ->whereDate('created_at', '<', $fromDate)
                ->sum('total_amount');

            $previousPayments = Transaction::where('worker_id', $workerId)
                ->where('type', 'payment')
                ->whereDate('created_at', '<', $fromDate)
                ->sum('total_amount');

            // بالنسبة للعامل: الرصيد = التوريدات (له) - المسحوبات (عليه)
            $openingBalance = $previousReceipts - $previousPayments;
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $periodDebit = $transactions->where('type', 'payment')->sum('total_amount');
        $periodCredit = $transactions->where('type', 'receipt')->sum('total_amount');
        $closingBalance = $openingBalance + $periodCredit - $periodDebit;

        // --- الإصلاح الجوهري هنا ---
        // حساب الرصيد التراكمي سطراً بسطر وتهيئة اسم حقل المبلغ للـ Resource
        $currentBalance = $openingBalance;
        $transactions->transform(function ($transaction) use (&$currentBalance) {
            // توحيد اسم الحقل لكي يقرأه StatementTransactionResource
            $transaction->amount = $transaction->total_amount;

            // حساب الرصيد التراكمي
            if ($transaction->type === 'receipt') {
                $currentBalance += $transaction->total_amount;
            } else {
                $currentBalance -= $transaction->total_amount;
            }
            $transaction->running_balance = $currentBalance;

            return $transaction;
        });

        return response()->json([
            'worker' => [
                'id' => (string) $worker->id,
                'name' => $worker->name,
                'phone' => $worker->phone,
            ],
            'period' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'summary' => [
                'opening_balance' => (float) $openingBalance,
                'formatted_opening_balance' => number_format($openingBalance, 0),
                'period_debit' => (float) $periodDebit,
                'formatted_period_debit' => number_format($periodDebit, 0),
                'period_credit' => (float) $periodCredit,
                'formatted_period_credit' => number_format($periodCredit, 0),
                'closing_balance' => (float) $closingBalance,
                'formatted_closing_balance' => number_format($closingBalance, 0),
            ],
            'transactions' => StatementTransactionResource::collection($transactions),
        ]);
    }

/**
     * 2. تقرير: كشف حساب خزينة أو بنك (Account Statement)
     */
    public function accountStatement(AccountStatementRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Account::class);
        Gate::authorize('viewAny', Transaction::class);

        $validated = $request->validated();
        $accountId = $validated['account_id'];
        $fromDate = $validated['from_date'] ?? null;
        $toDate = $validated['to_date'] ?? null;

        $account = Account::findOrFail($accountId);
        $query = Transaction::where('account_id', $accountId);
        $openingBalance = 0;

        if ($fromDate) {
            $previousReceipts = Transaction::where('account_id', $accountId)
                ->where('type', 'receipt')
                ->whereDate('created_at', '<', $fromDate)
                ->sum('total_amount');

            $previousPayments = Transaction::where('account_id', $accountId)
                ->where('type', 'payment')
                ->whereDate('created_at', '<', $fromDate)
                ->sum('total_amount');

            // بالنسبة للخزينة: الرصيد = الوارد - المنصرف
            $openingBalance = $previousReceipts - $previousPayments;
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $periodIn = $transactions->where('type', 'receipt')->sum('total_amount');
        $periodOut = $transactions->where('type', 'payment')->sum('total_amount');
        $closingBalance = $openingBalance + $periodIn - $periodOut;

        // --- توحيد المعايير وحساب الرصيد التراكمي ---
        $currentBalance = $openingBalance;
        $transactions->transform(function ($transaction) use (&$currentBalance) {
            // توحيد الحقل لكي يقرأه الـ Resource والواجهة الأمامية
            $transaction->amount = $transaction->total_amount;

            // حساب الرصيد التراكمي
            if ($transaction->type === 'receipt') {
                $currentBalance += $transaction->total_amount;
            } else {
                $currentBalance -= $transaction->total_amount;
            }
            $transaction->running_balance = $currentBalance;

            return $transaction;
        });

        return response()->json([
            'account' => [
                'id' => (string) $account->id,
                'name' => $account->name,
                'type' => $account->type,
            ],
            'period' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'summary' => [
                'opening_balance' => (float) $openingBalance,
                'formatted_opening_balance' => number_format($openingBalance, 0),
                'period_in' => (float) $periodIn,
                'formatted_period_in' => number_format($periodIn, 0),
                'period_out' => (float) $periodOut,
                'formatted_period_out' => number_format($periodOut, 0),
                'closing_balance' => (float) $closingBalance,
                'formatted_closing_balance' => number_format($closingBalance, 0),
            ],
            // استخدام الـ Resource الموحد
            'transactions' => StatementTransactionResource::collection($transactions),
        ]);
    }

/**
     * 3. تقرير: إجمالي المصروفات التشغيلية (Expenses Report)
     */
    public function expensesReport(ExpenseReportRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', ExpenseCategory::class);
        Gate::authorize('viewAny', Transaction::class);

        $validated = $request->validated();
        $fromDate = $validated['from_date'] ?? null;
        $toDate = $validated['to_date'] ?? null;

        // جلب الحركات الفردية مع العلاقات (التصنيف والخزينة) لملء الجدول
        $query = Transaction::with(['expenseCategory', 'account'])
            ->whereNotNull('expense_category_id')
            ->where('type', 'payment');

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $transactions = $query->orderBy('created_at', 'desc')->get();

        // حساب الإجمالي الكلي
        $totalExpenses = $transactions->sum('total_amount');

        // تهيئة الحركات لتطابق أعمدة الجدول في الواجهة الأمامية
        $formattedTransactions = $transactions->map(function ($transaction) {
            return [
                'id' => (string) $transaction->id,
                'date' => $transaction->created_at ? $transaction->created_at->format('Y-m-d H:i:s') : null,
                'category_name' => $transaction->expenseCategory ? $transaction->expenseCategory->name : 'غير مصنف',
                'account_name' => $transaction->account ? $transaction->account->name : '-',
                'amount' => (float) $transaction->total_amount,
                'formatted_amount' => number_format($transaction->total_amount, 0),
                'notes' => $transaction->notes,
            ];
        });

        return response()->json([
            'period' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            // تعديل الهيكل ليتطابق مع ما تنتظره الـ Vue Component
            'summary' => [
                'total' => (float) $totalExpenses,
                'formatted_total' => number_format($totalExpenses, 0),
            ],
            'transactions' => $formattedTransactions,
        ]);
    }
 /**
     * 4. تقرير: الأرصدة الشاملة / المركز المالي (Global Balances)
     */
    public function globalBalances(): JsonResponse
    {
        Gate::authorize('viewAny', Account::class);
        Gate::authorize('viewAny', Worker::class);

        // إجمالي النقدية في الخزائن والبنوك
        $accounts = Account::all();
        $totalTreasuryBalance = $accounts->where('type', 'treasury')->sum('balance');
        $totalBankBalance = $accounts->where('type', 'bank')->sum('balance');
        $totalCash = $totalTreasuryBalance + $totalBankBalance;

        // إجمالي أرصدة العمال
        // الرصيد الموجب: يعني للعامل أموال لدينا (دائن لنا - أمانات)
        // الرصيد السالب: يعني على العامل ديون لنا (مدين لنا - سلفيات)
        $workers = Worker::all();
        $totalCreditToWorkers = $workers->where('balance', '>', 0)->sum('balance');
        $totalDebitOnWorkers = abs($workers->where('balance', '<', 0)->sum('balance'));

        // تجهيز قائمة الخزائن والبنوك للجدول
        $formattedAccounts = $accounts->map(function ($account) {
            return [
                'id' => (string) $account->id,
                'name' => $account->name,
                'type' => $account->type, // 'treasury' or 'bank'
                'balance' => (float) $account->balance,
                'formatted_balance' => number_format($account->balance, 0),
            ];
        });

        // تجهيز قائمة العمال للجدول
        $formattedWorkers = $workers->map(function ($worker) {
            return [
                'id' => (string) $worker->id,
                'name' => $worker->name,
                'balance' => (float) $worker->balance, // مهم لتلوين الأرقام (أخضر/أحمر) في الواجهة
                'formatted_balance' => number_format($worker->balance, 0),
            ];
        });

        return response()->json([
            // الملخصات المسطحة (Flat) لتقرأها المربعات العلوية في الواجهة مباشرة
            'formatted_total_liquidity' => number_format($totalCash, 0),
            'formatted_total_debits' => number_format($totalDebitOnWorkers, 0),
            'formatted_total_credits' => number_format($totalCreditToWorkers, 0),

            // القوائم التفصيلية للجداول
            'accounts' => $formattedAccounts,
            'workers' => $formattedWorkers,
        ]);
    }
}
