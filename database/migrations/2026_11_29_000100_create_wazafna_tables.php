<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('code', 2)->unique();          // SA, AE, EG ...
            $t->string('name');                         // السعودية
            $t->string('slug')->unique();               // saudi-arabia
            $t->string('currency', 3)->default('SAR');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('country_id')->constrained()->cascadeOnDelete();
            $t->string('name');                         // الرياض
            $t->string('slug')->unique();               // riyadh
            $t->text('intro')->nullable();              // نص تعريفي لصفحة المدينة
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->unsignedBigInteger('wp_term_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');                         // التعليم
            $t->string('slug')->unique();               // education
            $t->text('intro')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->unsignedBigInteger('wp_term_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('logo')->nullable();
            $t->longText('about')->nullable();
            $t->string('website')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('verified')->default(false);
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->string('focus_keyword')->nullable();
            $t->unsignedBigInteger('wp_id')->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('job_listings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('slug');                         // arabic-teacher (الرابط = slug-id)
            $t->longText('description')->nullable();    // HTML
            $t->json('tasks')->nullable();
            $t->json('requirements')->nullable();
            $t->json('perks')->nullable();
            $t->string('employment_type', 20)->default('FULL_TIME'); // قيم Google
            $t->unsignedInteger('salary_min')->nullable();
            $t->unsignedInteger('salary_max')->nullable();
            $t->string('salary_currency', 3)->nullable();
            $t->string('salary_period', 10)->default('MONTH');
            $t->string('salary_text')->nullable();      // "يحدد بعد المقابلة"
            $t->string('experience')->nullable();
            $t->string('gender', 10)->nullable();
            $t->string('apply_url')->nullable();
            $t->string('apply_email')->nullable();
            $t->string('apply_whatsapp')->nullable();
            $t->string('status', 12)->default('published')->index(); // draft|pending|published
            $t->boolean('featured')->default(false)->index();
            $t->boolean('urgent')->default(false);
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamp('expires_at')->nullable()->index();
            $t->unsignedInteger('views')->default(0);
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->string('focus_keyword')->nullable();
            $t->string('image')->nullable();
            $t->unsignedBigInteger('wp_id')->nullable()->unique();
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });

        Schema::create('post_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedBigInteger('wp_term_id')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('cover')->nullable();
            $t->string('status', 12)->default('published')->index();
            $t->timestamp('published_at')->nullable()->index();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->string('focus_keyword')->nullable();
            $t->unsignedBigInteger('wp_id')->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->longText('body')->nullable();
            $t->string('template', 30)->default('default');
            $t->string('status', 12)->default('published');
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 320)->nullable();
            $t->unsignedBigInteger('wp_id')->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 700)->unique();     // مسار مفكوك التشفير، بدون / في الآخر
            $t->string('to_path', 700);
            $t->unsignedSmallInteger('code')->default(301);
            $t->unsignedInteger('hits')->default(0);
            $t->timestamp('last_hit_at')->nullable();
            $t->timestamps();
        });

        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('price')->default(0);   // بالريال
            $t->string('currency', 3)->default('SAR');
            $t->string('period', 10)->default('month'); // month|year
            $t->unsignedInteger('job_limit');           // وظائف في الفترة
            $t->unsignedSmallInteger('job_duration_days')->default(30);
            $t->unsignedSmallInteger('featured_limit')->default(0);
            $t->json('features')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->unsignedInteger('jobs_used')->default(0);
            $t->unsignedInteger('featured_used')->default(0);
            $t->string('status', 12)->default('active')->index();
            $t->timestamps();
        });

        Schema::create('ad_slots', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();                // job_after_title ...
            $t->string('name');
            $t->string('provider', 12)->default('none'); // none|adsense|direct
            $t->text('code')->nullable();               // كود AdSense أو HTML
            $t->string('image')->nullable();            // إعلان مباشر
            $t->string('url')->nullable();
            $t->unsignedSmallInteger('min_height')->default(0); // مساحة محجوزة ضد القفز
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('active')->default(false);
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('seeker')->after('email'); // admin|editor|company|seeker
            $t->foreignId('company_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('company_id');
            $t->dropColumn('role');
        });
        foreach (['ad_slots', 'subscriptions', 'plans', 'redirects', 'pages', 'posts', 'post_categories',
                  'job_listings', 'companies', 'categories', 'locations', 'countries'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
