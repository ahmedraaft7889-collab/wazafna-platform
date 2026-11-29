<?php

namespace App\Services\Social;

use App\Models\JobListing;

interface Network
{
    /** المفاتيح موجودة في .env؟ */
    public function enabled(): bool;

    /** ينشر ويرجّع رقم البوست عندهم. يرمي Exception لو فشل، أو SkipPost لو الوظيفة ماتنفعش للشبكة دي */
    public function post(JobListing $job, Message $msg): string;
}
