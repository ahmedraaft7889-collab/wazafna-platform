<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // آخر نسخة من تقارير سيرش كونسول وأناليتكس (الكرون بيحدّثها كل ساعة)
        Schema::create('google_reports', function (Blueprint $t) {
            $t->string('key', 64)->primary();
            $t->longText('data')->nullable();
            $t->text('error')->nullable();
            $t->timestamp('fetched_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_reports');
    }
};
