<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Account;
use Illuminate\Auth\Access\HandlesAuthorization;

class AccountPolicy
{
    use HandlesAuthorization;

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض القائمة.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('account.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض حساب محدد.
     */
    public function view(User $user, Account $account): bool
    {
        return $user->hasPermissionTo('account.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على إنشاء حساب.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('account.create');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على تعديل حساب.
     */
    public function update(User $user, Account $account): bool
    {
        return $user->hasPermissionTo('account.update');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على حذف حساب.
     */
    public function delete(User $user, Account $account): bool
    {
        return $user->hasPermissionTo('account.delete');
    }
}
