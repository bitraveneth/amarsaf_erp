<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ErpSetUserPassword extends Command
{
    protected $signature = 'erp:set-user-password
        {email : User email}
        {password : New plain password}
        {--name= : Display name when creating the user}
        {--role=super_admin : Role key when creating the user}
        {--create : Create the user if missing}';

    protected $description = 'Set a user password directly (no tinker, works with config:cache)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = (string) $this->argument('password');

        if ($email === '' || $password === '') {
            $this->error('Email and password are required.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user && ! $this->option('create')) {
            $this->error("User not found: {$email}. Re-run with --create to make the account.");

            return self::FAILURE;
        }

        if (! $user) {
            $user = User::create([
                'email' => $email,
                'name' => (string) ($this->option('name') ?: 'Super Admin'),
                'password' => Hash::make($password),
                'role' => (string) ($this->option('role') ?: 'super_admin'),
                'employee_id' => null,
            ]);
            $this->info("Created {$email}");
        } else {
            $user->password = Hash::make($password);
            $user->save();
            $this->info("Updated password for {$email}");
        }

        $this->syncPrimaryRole($user);

        return self::SUCCESS;
    }

    protected function syncPrimaryRole(User $user): void
    {
        if (! Schema::hasTable('user_roles') || empty($user->role)) {
            return;
        }

        DB::table('user_roles')->updateOrInsert(
            ['user_id' => $user->id, 'role_key' => $user->role],
            ['updated_at' => now(), 'created_at' => now()]
        );
    }
}
