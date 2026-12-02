<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('admin:configure {email?}')]
#[Description('Create or update the administrator login using a hidden password prompt.')]
class ConfigureAdmin extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Administrator email', config('admin.email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $password = $this->secret('Administrator password (minimum 8 characters)');
        $confirmation = $this->secret('Confirm administrator password');
        if (! is_string($password) || strlen($password) < 8 || $password !== $confirmation) {
            $this->error('Passwords must match and contain at least 8 characters.');

            return self::FAILURE;
        }

        $admin = User::where('role', 'admin')->first();
        if (User::where('email', $email)->when($admin, fn ($query) => $query->where('id', '!=', $admin->id))->exists()) {
            $this->error('That email address is already assigned to another account.');

            return self::FAILURE;
        }

        if (! $admin) {
            $admin = new User;
        }

        $admin->fill([
            'name' => 'Administrator',
            'email' => $email,
            'role' => 'admin',
            'password' => Hash::make($password),
            'is_active' => true,
        ])->save();

        $this->info('Administrator credentials updated.');

        return self::SUCCESS;
    }
}
