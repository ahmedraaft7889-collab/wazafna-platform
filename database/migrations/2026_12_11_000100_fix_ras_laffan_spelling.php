<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** توحيد إملاء «رأس لفان» (كانت متسجلة «راس لفان» من الووردبريس). الاسم بس، الـ slug والروابط زي ما هي. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('locations')->where('name', 'راس لفان')->update(['name' => 'رأس لفان']);
    }

    public function down(): void
    {
    }
};
