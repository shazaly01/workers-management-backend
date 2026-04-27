<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User; // افترضنا أن نظام المصادقة يعتمد على موديل User الافتراضي
use Illuminate\Auth\Access\HandlesAuthorization;

class TransactionPolicy
{
    use HandlesAuthorization;

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض قائمة الحركات المالية.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('transaction.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض تفاصيل حركة مالية محددة.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->hasPermissionTo('transaction.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على صرف سلفة.
     */
    public function createLoan(User $user): bool
    {
        return $user->hasPermissionTo('transaction.create_loan');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على إنشاء عملية شراء ذهب.
     */
    public function createGoldPurchase(User $user): bool
    {
        return $user->hasPermissionTo('transaction.create_gold_purchase');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على تسجيل مصروف تشغيلي.
     */
    public function createExpense(User $user): bool
    {
        return $user->hasPermissionTo('transaction.create_expense');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على عمل تسوية جردية (Settlement).
     */
    public function createSettlement(User $user): bool
    {
        return $user->hasPermissionTo('transaction.create_settlement');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على تحديث حركة مالية.
     * (غالباً في الأنظمة المالية الحقيقية يمنع التعديل ويُكتفى بالتسوية، لكن أضفناها احتياطاً)
     */
    public function update(User $user, Transaction $transaction): bool
    {
        // إذا كان هناك صلاحية خاصة بالتعديل، وإلا نربطها بصلاحية التسوية
        return $user->hasPermissionTo('transaction.create_settlement');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على حذف حركة مالية.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->hasPermissionTo('transaction.delete');
    }
}
