<?php

namespace App\Http\Resources\Api\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatementTransactionResource extends JsonResource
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
            'type' => $this->type, // 'receipt' (قبض) أو 'payment' (صرف)
            'amount' => (float) $this->amount,
            'formatted_amount' => number_format((float) $this->amount, 0),
            'notes' => $this->notes,

            // الرصيد التراكمي: عادة يتم حقنه (Inject) في الكنترولر أثناء الدوران على الحركات أو عبر SQL
            'running_balance' => isset($this->running_balance) ? (float) $this->running_balance : 0,
            'formatted_running_balance' => isset($this->running_balance) ? number_format((float) $this->running_balance, 0) : '0',

            // جلب أسماء العلاقات إن كانت محملة (Loaded)
            'category_name' => $this->whenLoaded('expenseCategory', function () {
                return $this->expenseCategory->name;
            }),
            'account_name' => $this->whenLoaded('account', function () {
                return $this->account->name;
            }),

            // التواريخ
            'date' => $this->date ?? ($this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null),
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
        ];
    }
}
