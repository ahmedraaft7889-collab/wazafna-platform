<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('link_checks', function (Blueprint $t) {
            $t->id();
            $t->char('hash', 32)->unique();      // md5(url)
            $t->text('url');
            $t->unsignedSmallInteger('status')->nullable(); // null = مافيش رد خالص
            $t->boolean('broken')->default(false)->index();
            $t->timestamp('checked_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_checks');
    }
};
