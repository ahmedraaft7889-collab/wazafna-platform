<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * نسخة احتياطية مضغوطة لقاعدة البيانات في storage/app/private/backups (تحتفظ بآخر 4 نسخ).
 * شغالة عبر PDO مباشرة علشان تشتغل على الاستضافة المشتركة حتى لو mysqldump مقفول.
 */
class BackupDatabase extends Command
{
    protected $signature = 'wazafna:backup-db {--keep=4 : عدد النسخ المحتفظ بها}';

    protected $description = 'حفظ نسخة احتياطية مضغوطة لقاعدة البيانات';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $dir = 'backups';
        $disk->makeDirectory($dir);

        $stamp = now()->format('Y-m-d_His');
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $dbPath = DB::connection()->getDatabaseName();
            $raw = $dbPath && is_file($dbPath) ? (string) file_get_contents($dbPath) : '';
            $path = "{$dir}/db-{$stamp}.sqlite.gz";
            $disk->put($path, (string) gzencode($raw, 9));
        } else {
            $pdo = DB::connection()->getPdo();
            $tables = array_map('current', $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM));
            $out = "-- Wazafna DB backup ({$stamp})\nSET FOREIGN_KEY_CHECKS=0;\n\n";
            foreach ($tables as $table) {
                $qTable = '`'.str_replace('`', '``', (string) $table).'`';
                $create = $pdo->query("SHOW CREATE TABLE {$qTable}")->fetch(\PDO::FETCH_NUM);
                $out .= "DROP TABLE IF EXISTS {$qTable};\n".($create[1] ?? '').";\n\n";

                $stmt = $pdo->query("SELECT * FROM {$qTable}");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                    $out .= "INSERT INTO {$qTable} VALUES (".implode(',', $vals).");\n";
                }
                $out .= "\n";
            }
            $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
            $path = "{$dir}/db-{$stamp}.sql.gz";
            $disk->put($path, (string) gzencode($out, 9));
        }

        // الاحتفاظ بآخر N نسخ فقط
        $keep = max(1, (int) $this->option('keep'));
        $files = collect($disk->files($dir))->sort()->values();
        if ($files->count() > $keep) {
            foreach ($files->slice(0, $files->count() - $keep) as $old) {
                $disk->delete($old);
            }
        }

        $this->info("✓ Backup saved: {$path}");

        return self::SUCCESS;
    }
}
