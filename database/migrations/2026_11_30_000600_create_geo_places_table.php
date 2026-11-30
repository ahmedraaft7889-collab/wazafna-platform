<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // إحداثيات المدن لخريطة الزوار: كل مدن GeoNames (CC BY 4.0) + اللي بنلاقيه من OpenStreetMap بعد كده
        Schema::create('geo_places', function (Blueprint $t) {
            $t->string('key', 80)->primary();          // SA|riyadh
            $t->decimal('lat', 7, 3)->nullable();     // null = دوّرنا ومالقيناش
            $t->decimal('lon', 7, 3)->nullable();
            $t->string('src', 8)->default('gn');
            $t->timestamp('updated_at')->nullable();
        });

        $file = database_path('data/geo-cities.csv.gz');
        if (! is_file($file) || app()->runningUnitTests()) return;   // الاختبارات بتحط المدن اللي محتاجاها
        $rows = [];
        foreach (explode("\n", gzdecode(file_get_contents($file))) as $line) {
            $p = explode(',', $line);
            if (count($p) !== 3) continue;
            $rows[] = ['key' => $p[0], 'lat' => $p[1], 'lon' => $p[2], 'src' => 'gn'];
            if (count($rows) === 2000) { DB::table('geo_places')->insertOrIgnore($rows); $rows = []; }
        }
        if ($rows) DB::table('geo_places')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_places');
    }
};
