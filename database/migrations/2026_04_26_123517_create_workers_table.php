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
        Schema::create('workers', function (Blueprint $table) {
            $table->decimal('id', 18, 0)->primary();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->decimal('balance', 18, 2)->default(0); // الرصيد: بالسالب يعني مديونية على العامل، بالموجب يعني رصيد دائن لصالحه
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workers');
    }
};
