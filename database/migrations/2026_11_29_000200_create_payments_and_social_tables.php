<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('amount');               // بالهللة (أصغر وحدة)
            $t->string('currency', 3)->default('SAR');
            $t->string('provider', 20)->default('moyasar');   // moyasar|wallet|manual
            $t->string('provider_id')->nullable()->unique(); // رقم الفاتورة عند Moyasar
            $t->string('status', 12)->default('initiated')->index(); // initiated|review|paid|failed|expired
            $t->string('payer', 30)->nullable();             // رقم المحفظة اللي حوّل منها
            $t->string('receipt')->nullable();                // صورة إيصال التحويل (disk local)
            $t->string('note', 500)->nullable();              // سبب الرفض مثلًا
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('pay_url', 500)->nullable();
            $t->json('meta')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('social_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $t->string('network', 20);                   // telegram|facebook|x|linkedin|pinterest|whatsapp
            $t->string('status', 12)->default('pending'); // sent|failed|skipped|manual
            $t->string('external_id')->nullable();
            $t->text('error')->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->unique(['job_listing_id', 'network']);
        });

        Schema::table('job_listings', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->after('company_id')->constrained()->nullOnDelete(); // مين نزّلها
            $t->foreignId('subscription_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
        Schema::table('companies', function (Blueprint $t) {
            $t->string('status', 12)->default('active')->after('verified'); // active|blocked
        });
        Schema::table('plans', function (Blueprint $t) {
            $t->unsignedInteger('price_egp')->default(0)->after('currency'); // سعر الشركات المصرية بالجنيه
        });
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('price_egp'));
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('status'));
        Schema::table('job_listings', function (Blueprint $t) {
            $t->dropConstrainedForeignId('subscription_id');
            $t->dropConstrainedForeignId('user_id');
        });
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('payments');
    }
};
