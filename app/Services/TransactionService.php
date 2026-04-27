<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Account;
use App\Models\Worker;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * توليد معرف فريد مكون من 18 رقم
     */
    private function generateId(): string
    {
        // التاريخ والوقت (14 رقم) + 4 أرقام عشوائية = 18 رقم
        return date('YmdHis') . str_pad((string) rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * تسجيل حركة صرف (Payment)
     * خروج أموال من الخزينة/البنك
     */
    public function processPayment(array $data): Transaction
    {
        return DB::transaction(function () use ($data) {
            // استدعاء الحساب مع قفل الصف لتجنب التعديل المتزامن
            $account = Account::lockForUpdate()->findOrFail($data['account_id']);

            // خصم المبلغ من الخزينة
            $account->balance -= $data['amount'];
            $account->save();

            $workerBalanceAfter = null;
            if (!empty($data['worker_id'])) {
                $worker = Worker::lockForUpdate()->findOrFail($data['worker_id']);
                // صرف للعامل يعني سلفة (نقص رصيده / زيادة مديونيته)
                $worker->balance -= $data['amount'];
                $worker->save();
                $workerBalanceAfter = $worker->balance;
            }

            return Transaction::create([
                'id' => $this->generateId(),
                'account_id' => $account->id,
                'worker_id' => $data['worker_id'] ?? null,
                'expense_category_id' => $data['expense_category_id'] ?? null,
                'type' => 'payment',
                'total_amount' => $data['amount'],
                'paid_amount' => $data['amount'],
                'worker_balance_after' => $workerBalanceAfter,
                'account_balance_after' => $account->balance,
                'notes' => $data['notes'],
            ]);
        });
    }

    /**
     * تسجيل حركة إيراد/قبض (Receipt)
     * دخول أموال إلى الخزينة/البنك
     */
    public function processReceipt(array $data): Transaction
    {
        return DB::transaction(function () use ($data) {
            $account = Account::lockForUpdate()->findOrFail($data['account_id']);

            // إضافة المبلغ للخزينة
            $account->balance += $data['amount'];
            $account->save();

            $workerBalanceAfter = null;
            if (!empty($data['worker_id'])) {
                $worker = Worker::lockForUpdate()->findOrFail($data['worker_id']);
                // إيراد من العامل يعني سداد أو توريد ذهب (زيادة رصيده لصالحه)
                $worker->balance += $data['amount'];
                $worker->save();
                $workerBalanceAfter = $worker->balance;
            }

            return Transaction::create([
                'id' => $this->generateId(),
                'account_id' => $account->id,
                'worker_id' => $data['worker_id'] ?? null,
                'expense_category_id' => null,
                'type' => 'receipt',
                'total_amount' => $data['amount'],
                'paid_amount' => $data['amount'],
                'worker_balance_after' => $workerBalanceAfter,
                'account_balance_after' => $account->balance,
                'notes' => $data['notes'],
            ]);
        });
    }

    /**
     * تعديل حركة مالية (يشمل عكس القيود السابقة وتطبيق الجديدة)
     */
    public function updateTransaction(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data) {
            // 1. عكس تأثير الحركة القديمة لإرجاع الأرصدة لما كانت عليه
            $oldAccount = Account::lockForUpdate()->findOrFail($transaction->account_id);
            if ($transaction->type === 'payment') {
                $oldAccount->balance += $transaction->total_amount;
            } else {
                $oldAccount->balance -= $transaction->total_amount;
            }
            $oldAccount->save();

            if ($transaction->worker_id) {
                $oldWorker = Worker::lockForUpdate()->findOrFail($transaction->worker_id);
                if ($transaction->type === 'payment') {
                    $oldWorker->balance += $transaction->total_amount;
                } else {
                    $oldWorker->balance -= $transaction->total_amount;
                }
                $oldWorker->save();
            }

            // 2. تطبيق تأثير الحركة الجديدة بناءً على البيانات المُحدثة
            $newAccountId = $data['account_id'] ?? $transaction->account_id;
            $newAmount = $data['amount'] ?? $transaction->total_amount;

            $newWorkerId = array_key_exists('worker_id', $data) ? $data['worker_id'] : $transaction->worker_id;

            $newAccount = ($newAccountId === $oldAccount->id) ? $oldAccount : Account::lockForUpdate()->findOrFail($newAccountId);
            if ($transaction->type === 'payment') {
                $newAccount->balance -= $newAmount;
            } else {
                $newAccount->balance += $newAmount;
            }
            $newAccount->save();

            $workerBalanceAfter = null;
            if ($newWorkerId) {
                $newWorker = (isset($oldWorker) && $newWorkerId === $oldWorker->id) ? $oldWorker : Worker::lockForUpdate()->findOrFail($newWorkerId);
                if ($transaction->type === 'payment') {
                    $newWorker->balance -= $newAmount;
                } else {
                    $newWorker->balance += $newAmount;
                }
                $newWorker->save();
                $workerBalanceAfter = $newWorker->balance;
            }

            // 3. حفظ سجل الحركة الجديد
            $transaction->update([
                'account_id' => $newAccountId,
                'worker_id' => $newWorkerId,
                'expense_category_id' => array_key_exists('expense_category_id', $data) ? $data['expense_category_id'] : $transaction->expense_category_id,
                'total_amount' => $newAmount,
                'paid_amount' => $newAmount,
                'worker_balance_after' => $workerBalanceAfter,
                'account_balance_after' => $newAccount->balance,
                'notes' => $data['notes'] ?? $transaction->notes,
            ]);

            return $transaction->fresh();
        });
    }
}
