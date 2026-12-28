<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ApolloSuperAdmin extends Command
{
    protected $signature = 'apollo:super-admin {email : Login email} {--name=Apollo Super Admin} {--password= : Leave empty to be prompted}';

    protected $description = 'Create a Super Admin, or reset the password of an existing one';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $password = (string) ($this->option('password') ?: $this->secret('Password (min 12 chars, upper, lower, number)'));

        $v = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', 'min:12', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/\d/'],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $admin = PlatformAdmin::where('email', $email)->first();
        if ($admin) {
            $admin->forceFill(['password' => $password, 'status' => 'active'])->save();
            $this->info("Password reset for Super Admin {$email}.");
        } else {
            PlatformAdmin::create(['name' => $this->option('name'), 'email' => $email, 'password' => $password, 'status' => 'active']);
            $this->info("Super Admin {$email} created.");
        }
        $this->line('Sign in at '.config('apollo.frontend_url').'/admin/login');

        return self::SUCCESS;
    }
}
