<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الباحثين اللي مشتركين في تنبيهات الوظايف و/أو النشرة البريدية (إيميل واحد = اشتراك واحد)
        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('alerts')->default(true);
            $t->boolean('newsletter')->default(true);
            $t->string('frequency', 10)->default('daily');   // daily|weekly
            $t->string('token', 48)->unique();                // للتأكيد وإلغاء الاشتراك
            $t->timestamp('confirmed_at')->nullable()->index();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamp('last_sent_at')->nullable();        // آخر تنبيه اتبعت (الوظايف الجديدة بتتحسب من هنا)
            $t->timestamp('checked_at')->nullable()->index(); // آخر مرة اتشيك عليه
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('newsletters', function (Blueprint $t) {
            $t->id();
            $t->string('subject');
            $t->longText('body');                             // Markdown
            $t->boolean('include_jobs')->default(true);       // يضيف آخر الوظايف تحت الرسالة
            $t->foreignId('country_id')->nullable()->constrained()->nullOnDelete(); // الجمهور: دولة معينة أو الكل
            $t->string('status', 10)->default('draft');       // draft|sending|sent
            $t->unsignedBigInteger('cursor_id')->default(0);  // آخر مشترك اتبعتله
            $t->unsignedInteger('sent_count')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // مشاهدات وضغطات كل مكان إعلان في اليوم
        Schema::create('ad_stats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ad_slot_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->unsignedInteger('impressions')->default(0);
            $t->unsignedInteger('clicks')->default(0);
            $t->unique(['ad_slot_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_stats');
        Schema::dropIfExists('newsletters');
        Schema::dropIfExists('subscribers');
    }
};
