<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Account;
use Illuminate\Support\Str;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // استخدام أرقام عشوائية ثابتة الطول لمعرفات النظام الافتراضية
        // أو يمكن استخدام Str::uuid()->getInteger() كبديل لتحويله لـ Decimal

        $accounts = [
            [
                'id' => '100000000000000001', // معرف ثابت للخزينة
                'name' => 'الخزينة الرئيسية',
                'type' => 'treasury',
                'balance' => 0,
                'is_active' => true,
            ],
            [
                'id' => '100000000000000002', // معرف ثابت للبنك
                'name' => 'الحساب البنكي',
                'type' => 'bank',
                'balance' => 0,
                'is_active' => true,
            ]
        ];

        foreach ($accounts as $account) {
            Account::updateOrCreate(
                ['id' => $account['id']], // البحث بالـ ID لعدم التكرار
                $account
            );
        }
    }
}
