<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Worker;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerPolicy
{
    use HandlesAuthorization;

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض القائمة.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('worker.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على عرض عامل محدد.
     */
    public function view(User $user, Worker $worker): bool
    {
        return $user->hasPermissionTo('worker.view');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على إضافة عامل.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('worker.create');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على تعديل عامل.
     */
    public function update(User $user, Worker $worker): bool
    {
        return $user->hasPermissionTo('worker.update');
    }

    /**
     * تحديد ما إذا كان المستخدم قادراً على حذف عامل.
     */
    public function delete(User $user, Worker $worker): bool
    {
        return $user->hasPermissionTo('worker.delete');
    }
}
