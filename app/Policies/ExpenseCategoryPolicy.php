<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ExpenseCategory;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExpenseCategoryPolicy
{
    use HandlesAuthorization;

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض القائمة.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('expense_category.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض تصنيف محدد.
     */
    public function view(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->hasPermissionTo('expense_category.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على إنشاء تصنيف.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('expense_category.create');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على تعديل تصنيف.
     */
    public function update(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->hasPermissionTo('expense_category.update');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على حذف تصنيف.
     */
    public function delete(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->hasPermissionTo('expense_category.delete');
    }
}
