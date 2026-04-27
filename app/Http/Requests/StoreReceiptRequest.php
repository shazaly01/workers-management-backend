<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'string', 'exists:accounts,id'], // الخزينة أو البنك الذي سيستلم الأموال
            'amount' => ['required', 'numeric', 'min:0.01'], // المبلغ المستلم
            'worker_id' => ['nullable', 'string', 'exists:workers,id'], // إذا كان الإيراد من عامل (مثال: جلب ذهباً أو سدد نقداً)
            'notes' => ['required', 'string'], // البيان أو الملحوظة (مثل: "قيمة توريد ذهب")
        ];
    }
}
