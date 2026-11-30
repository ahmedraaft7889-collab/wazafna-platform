<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** الوظيفة ممكن تبقى في أكتر من تخصص (زي الووردبريس). category_id يفضل التخصص الأساسي اللي بيظهر على الكارت. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_job_listing', function (Blueprint $t) {
            $t->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->primary(['job_listing_id', 'category_id']);
            $t->index('category_id');
        });

        DB::table('category_job_listing')->insertUsing(['job_listing_id', 'category_id'],
            DB::table('job_listings')->whereNotNull('category_id')->select('id', 'category_id'));
    }

    public function down(): void
    {
        Schema::dropIfExists('category_job_listing');
    }
};
