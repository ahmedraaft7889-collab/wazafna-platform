<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeAdmin extends Command
{
    protected $signature = 'wazafna:make-admin {email} {--name=أحمد} {--role=admin} {--password=}';

    protected $description = 'إنشاء حساب مدير أو محرر للوحة التحكم (أو تغيير باسورده)';

    public function handle(): int
    {
        $role = $this->option('role');
        if (! in_array($role, ['admin', 'editor'], true)) {
            $this->error('الدور لازم يكون admin أو editor');

            return self::FAILURE;
        }
        $password = $this->option('password') ?: Str::password(16, symbols: false);
        $user = User::updateOrCreate(['email' => strtolower($this->argument('email'))], [
            'name' => $this->option('name'), 'password' => $password, 'role' => $role,
        ]);
        $this->info("تم: {$user->email} ({$role})");
        if (! $this->option('password')) {
            $this->line("الباسورد: {$password}  (غيّره بعد أول دخول)");
        }

        return self::SUCCESS;
    }
}
