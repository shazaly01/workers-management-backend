<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'account_id' => (string) $this->account_id,
            'worker_id' => $this->worker_id ? (string) $this->worker_id : null,
            'expense_category_id' => $this->expense_category_id ? (string) $this->expense_category_id : null,

            'type' => $this->type,

            'total_amount' => (float) $this->total_amount,
            'formatted_total_amount' => number_format($this->total_amount, 0),

            'paid_amount' => (float) $this->paid_amount,
            'formatted_paid_amount' => number_format($this->paid_amount, 0),

            'worker_balance_after' => $this->worker_balance_after !== null ? (float) $this->worker_balance_after : null,
            'formatted_worker_balance_after' => $this->worker_balance_after !== null ? number_format($this->worker_balance_after, 0) : null,

            'account_balance_after' => (float) $this->account_balance_after,
            'formatted_account_balance_after' => number_format($this->account_balance_after, 0),

            'notes' => $this->notes,

            'created_at' => $this->created_at ? $this->created_at->toDateTimeString() : null,

            // استدعاء العلاقات في حال تم تحميلها مع الاستعلام لتقليل عدد الاستعلامات
            'account' => new AccountResource($this->whenLoaded('account')),
            'worker' => new WorkerResource($this->whenLoaded('worker')),
            'expense_category' => new ExpenseCategoryResource($this->whenLoaded('expenseCategory')),
        ];
    }
}
