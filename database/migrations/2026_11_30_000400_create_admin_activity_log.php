<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سجل نشاط لوحة التحكم: كل زيارة (دخول لحد الخروج أو 30 دقيقة سكون) وكل حركة جواها.
 * من غير foreign keys عشان لو العضو اتشال من الفريق سجله يفضل زي ما هو.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_visits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('user_name')->nullable();
            $t->string('user_email')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 300)->nullable();
            $t->string('started_by', 20)->default('login'); // login | remember | resume
            $t->timestamp('started_at')->index();
            $t->timestamp('last_seen_at');
            $t->timestamp('ended_at')->nullable();
            $t->string('end_reason', 20)->nullable(); // logout
            $t->unsignedInteger('actions_count')->default(0);
        });

        Schema::create('admin_activities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('visit_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('user_name')->nullable();
            $t->string('event', 30)->default('request'); // request | login | logout | login_failed
            $t->string('method', 8)->nullable();
            $t->string('route', 80)->nullable();
            $t->string('path', 300)->nullable();
            $t->string('label', 120);
            $t->string('subject', 200)->nullable();
            $t->unsignedSmallInteger('status')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
        Schema::dropIfExists('admin_visits');
    }
};
