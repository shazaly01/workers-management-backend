<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // التحقق من الصلاحيات سيتم في Controller عبر الـ Policy
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'string', 'exists:accounts,id'], // الخزينة أو البنك الذي سيتم الصرف منه
            'amount' => ['required', 'numeric', 'min:0.01'], // المبلغ المنصرف
            'worker_id' => ['nullable', 'string', 'exists:workers,id'], // إذا كان الصرف لعامل
            'expense_category_id' => ['nullable', 'string', 'exists:expense_categories,id'], // إذا كان الصرف لمصروف تشغيلي
            'notes' => ['required', 'string'], // البيان أو الملحوظة (جعلتها مطلوبة لضمان وضوح الحركة مالياً)
        ];
    }

    /**
     * تكوين قواعد إضافية للتحقق من المنطق
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // منع اختيار عامل ومصروف في نفس حركة الصرف لتجنب تداخل القيود
            if ($this->filled('worker_id') && $this->filled('expense_category_id')) {
                $validator->errors()->add('worker_id', 'لا يمكن تحديد عامل وتصنيف مصروف في نفس حركة الصرف.');
            }
        });
    }
}
