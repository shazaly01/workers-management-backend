<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->decimal('id', 18, 0)->primary();

            // مفاتيح الربط
            $table->decimal('account_id', 18, 0); // الخزينة أو البنك
            $table->decimal('worker_id', 18, 0)->nullable(); // متصل بالعامل في حال السلفة أو الشراء
            $table->decimal('expense_category_id', 18, 0)->nullable(); // متصل بالمصروف في حال المصروفات

            // نوع الحركة: loan (سلفة), gold_purchase (شراء ذهب), expense (مصروف), settlement (تسوية)
            $table->string('type');

            // القيم المالية
            $table->decimal('total_amount', 18, 2); // القيمة الإجمالية للعملية (مثال: قيمة الذهب المشترى بالكامل)
            $table->decimal('paid_amount', 18, 2)->default(0); // المبلغ النقدي الفعلي الذي تم صرفه من/إلى الخزينة

            // لقطات الأرصدة (لحفظ حالة الرصيد وقت الحركة لضمان سلامة كشف الحساب)
            $table->decimal('worker_balance_after', 18, 2)->nullable();
            $table->decimal('account_balance_after', 18, 2);

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
