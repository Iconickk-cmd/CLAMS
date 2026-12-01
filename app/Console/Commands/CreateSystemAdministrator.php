<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateSystemAdministrator extends Command
{
    protected $signature = 'app:create-system-administrator';

    protected $description = 'Create a Chamira Systems platform administrator account';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Administrator full name'));

        if ($name === '') {
            $this->error('Name cannot be empty.');
            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->ask('Administrator email address')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please enter a valid email address.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('A user with this email address already exists.');
            return self::FAILURE;
        }

        $role = Role::where('name', 'SystemAdministrator')
            ->where('scope', Role::SCOPE_PLATFORM)
            ->first();

        if (!$role) {
            $this->error('The platform SystemAdministrator role was not found.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimum 12 characters)');

        if (strlen($password) < 12) {
            $this->error('Password must contain at least 12 characters.');
            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('Confirm password');

        if (!hash_equals($password, $confirmation)) {
            $this->error('Passwords do not match.');
            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password, $role) {
                $user = new User();
                $user->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                                    'account_type' => User::ACCOUNT_TYPE_PLATFORM,
                    'company_id' => null,
                    'employee_id' => null,
                ])->save();

                $user->assignRole($role);
            });
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Administrator account creation failed. Check the application logs.');
            return self::FAILURE;
        }

        $this->info('Platform SystemAdministrator account created successfully.');
        $this->line('Email: ' . $email);

        return self::SUCCESS;
    }
}