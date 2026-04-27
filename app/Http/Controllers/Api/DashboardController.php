<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Worker;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * استخراج إحصائيات لوحة التحكم الشاملة
     */
    public function stats(): JsonResponse
    {
        $today = Carbon::today();
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        // 1. بطاقات الأرصدة والسيولة
        $accounts = Account::all();
        $totalLiquidity = $accounts->sum('balance'); // إجمالي السيولة في الخزائن والبنوك

        $workers = Worker::all();
        $totalCreditToWorkers = $workers->where('balance', '>', 0)->sum('balance'); // التزامات علينا للعمال
        $totalDebitOnWorkers = abs($workers->where('balance', '<', 0)->sum('balance')); // ديون لنا على العمال

        // 2. ملخص حركة اليوم
        $todayReceipts = Transaction::whereDate('created_at', $today)->where('type', 'receipt')->sum('total_amount');
        $todayPayments = Transaction::whereDate('created_at', $today)->where('type', 'payment')->sum('total_amount');

        // 3. تحليل مصروفات الشهر الحالي (للرسم البياني)
        $monthlyExpensesData = Transaction::whereNotNull('expense_category_id')
            ->where('type', 'payment')
            ->whereMonth('created_at', $currentMonth)
            ->whereYear('created_at', $currentYear)
            ->select('expense_category_id', DB::raw('SUM(total_amount) as total'))
            ->groupBy('expense_category_id')
            ->with('expenseCategory')
            ->get();

        $totalMonthlyExpenses = $monthlyExpensesData->sum('total');

        $expensesChart = $monthlyExpensesData->map(function ($expense) {
            return [
                'category' => $expense->expenseCategory ? $expense->expenseCategory->name : 'غير مصنف',
                'amount' => (float) $expense->total,
                'formatted_amount' => number_format($expense->total, 0),
            ];
        });

        // 4. آخر 5 حركات في النظام (للشريط الجانبي أو الجدول السريع)
        $recentTransactions = Transaction::with(['account', 'worker', 'expenseCategory'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($transaction) {
                // تحديد البيان السريع للحركة
                $description = 'حركة حرة';
                if ($transaction->worker) {
                    $description = 'عامل: ' . $transaction->worker->name;
                } elseif ($transaction->expenseCategory) {
                    $description = 'مصروف: ' . $transaction->expenseCategory->name;
                }

                return [
                    'id' => (string) $transaction->id,
                    'type' => $transaction->type,
                    'amount' => (float) $transaction->total_amount,
                    'formatted_amount' => number_format($transaction->total_amount, 0),
                    'date' => $transaction->created_at->format('Y-m-d H:i:s'),
                    'account_name' => $transaction->account ? $transaction->account->name : '-',
                    'description' => $description,
                ];
            });

        // تجميع وإرجاع الاستجابة
        return response()->json([
            'balances' => [
                'liquidity' => (float) $totalLiquidity,
                'formatted_liquidity' => number_format($totalLiquidity, 0),
                'credit_to_workers' => (float) $totalCreditToWorkers,
                'formatted_credit_to_workers' => number_format($totalCreditToWorkers, 0),
                'debit_on_workers' => (float) $totalDebitOnWorkers,
                'formatted_debit_on_workers' => number_format($totalDebitOnWorkers, 0),
            ],
            'today_summary' => [
                'receipts' => (float) $todayReceipts,
                'formatted_receipts' => number_format($todayReceipts, 0),
                'payments' => (float) $todayPayments,
                'formatted_payments' => number_format($todayPayments, 0),
            ],
            'monthly_expenses' => [
                'total' => (float) $totalMonthlyExpenses,
                'formatted_total' => number_format($totalMonthlyExpenses, 0),
                'chart_data' => $expensesChart,
            ],
            'recent_transactions' => $recentTransactions,
        ]);
    }
}
