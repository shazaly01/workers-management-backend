<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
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
            'account_id' => ['sometimes', 'required', 'string', 'exists:accounts,id'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'worker_id' => ['nullable', 'string', 'exists:workers,id'],
            'expense_category_id' => ['nullable', 'string', 'exists:expense_categories,id'],
            'notes' => ['sometimes', 'required', 'string'],
        ];
    }

    /**
     * تكوين قواعد إضافية للتحقق من المنطق
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->filled('worker_id') && $this->filled('expense_category_id')) {
                $validator->errors()->add('worker_id', 'لا يمكن تحديد عامل وتصنيف مصروف في نفس حركة الصرف.');
            }
        });
    }
}
