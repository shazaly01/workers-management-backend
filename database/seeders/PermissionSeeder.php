<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إعادة تعيين ذاكرة الصلاحيات المؤقتة لضمان تطبيق التغييرات فوراً
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guardName = 'api';

        // 2. قائمة شاملة بكافة الصلاحيات المطلوبة لنظام شونة الذهب
        $permissions = [
            'dashboard.view',

            // إدارة المستخدمين النظام (للمدراء)
            'user.view', 'user.create', 'user.update', 'user.delete',
            'role.view', 'role.create', 'role.update', 'role.delete',

            // إدارة العمال
            'worker.view', 'worker.create', 'worker.update', 'worker.delete',

            // إدارة الحسابات (الخزينة والبنك)
            'account.view', 'account.create', 'account.update', 'account.delete',

            // تصنيفات المصروفات
            'expense_category.view', 'expense_category.create', 'expense_category.update', 'expense_category.delete',

            // الحركات المالية (تم تفصيلها للتحكم الدقيق)
            'transaction.view', // عرض الحركات وكشوف الحسابات
            'transaction.create_loan', // صرف سلفة/مديونية للعامل
            'transaction.create_gold_purchase', // شراء ذهب من العامل
            'transaction.create_expense', // دفع مصروف تشغيلي
            'transaction.create_settlement', // عمل تسوية جردية (صلاحية حساسة)
            'transaction.delete', // حذف أو إلغاء حركة (صلاحية خطيرة)

            // الإعدادات
            'setting.view', 'setting.update',
        ];

        // إنشاء الصلاحيات في قاعدة البيانات
        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => $guardName]);
        }

        // --- 3. إنشاء الأدوار وتوزيع الصلاحيات بدقة ---

        // أ. دور Super Admin (يملك كل شيء عبر Gate::before فلا داعي لمنحه صلاحيات يدوياً)
        Role::create(['name' => 'Super Admin', 'guard_name' => $guardName]);

        // ب. دور Admin (مدير النظام - يملك كل الصلاحيات المسجلة)
        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => $guardName]);
        $adminRole->givePermissionTo(Permission::all());

        // ج. دور Accountant (المحاسب أو موظف الشونة) - بديل لـ Data Entry
        $accountantRole = Role::create(['name' => 'Accountant', 'guard_name' => $guardName]);

        // نحدد له فقط العمليات اليومية ونحرمه من التسويات الخطيرة وحذف الحركات
        $accountantRole->givePermissionTo([
            'dashboard.view',
            'worker.view', 'worker.create', 'worker.update',
            'expense_category.view',
            'account.view',
            'transaction.view',
            'transaction.create_loan',
            'transaction.create_gold_purchase',
            'transaction.create_expense',
        ]);

        // د. دور Auditor (المراجع أو المالك للاطلاع فقط)
        $auditorRole = Role::create(['name' => 'Auditor', 'guard_name' => $guardName]);

        // المراجع يحصل على أي صلاحية تحتوي على كلمة view فقط
        $viewPermissions = Permission::where('name', 'like', '%.view')->pluck('name');
        $auditorRole->givePermissionTo($viewPermissions);
    }
}
