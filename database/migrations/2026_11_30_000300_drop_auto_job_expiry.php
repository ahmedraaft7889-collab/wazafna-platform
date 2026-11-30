<?php

use App\Console\Commands\ImportWordpress;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * الوظايف المنقولة من الووردبريس كان تاريخ انتهائها متولّد (النشر + 30 يوم).
 * ده مش موعد حقيقي، فبنشيله والوظيفة تمشي على قاعدة الـ 30 يوم من غير validThrough.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('job_listings')->whereNotNull('wp_id')->whereNotNull('expires_at')->whereNotNull('published_at')
            ->get(['id', 'published_at', 'expires_at'])
            ->filter(fn ($j) => ImportWordpress::isAutoExpiry(Carbon::parse($j->published_at), Carbon::parse($j->expires_at)))
            ->each(fn ($j) => DB::table('job_listings')->where('id', $j->id)->update(['expires_at' => null]));
    }

    public function down(): void
    {
        // مفيش رجوع: التاريخ المتولّد بيتحسب تاني من قاعدة الـ 30 يوم
    }
};
