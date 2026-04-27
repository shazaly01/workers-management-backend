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
        // محاسبياً بالنسبة للعامل:
        // الصرف (payment) يعني أنه أخذ سلفة، بالتالي هو مدين (عليه)
        // القبض (receipt) يعني أنه سدد أو ورّد ذهباً، بالتالي هو دائن (له)

        $debit = $this->type === 'payment' ? $this->total_amount : 0;
        $credit = $this->type === 'receipt' ? $this->total_amount : 0;

        return [
            'id' => (string) $this->id,
            'date' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
            'type' => $this->type,

            // المبالغ
            'debit' => (float) $debit,
            'formatted_debit' => number_format($debit, 0),

            'credit' => (float) $credit,
            'formatted_credit' => number_format($credit, 0),

            // الرصيد التراكمي في لحظة الحركة
            'balance_after' => (float) $this->worker_balance_after,
            'formatted_balance_after' => number_format($this->worker_balance_after, 0),

            'notes' => $this->notes,
        ];
    }
}
