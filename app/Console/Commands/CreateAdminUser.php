<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class CreateAdminUser extends Command
{
    protected $signature = 'user:create {role} {email} {password} {--name=User}';
    protected $description = 'Create a user with specified role and JWT token';

    public function handle()
    {
        $role = $this->argument('role');
        $email = $this->argument('email');
        $password = $this->argument('password');
        $name = $this->option('name');

        // Validate role
        if (!in_array($role, ['admin', 'sales', 'customer', 'user'])) {
            $this->error('Invalid role! Use: admin, sales, customer, or user');
            return 1;
        }

        // Check if user already exists
        if (User::where('email', $email)->exists()) {
            $this->error('User with this email already exists!');
            return 1;
        }

        // Create user
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role
        ]);

        // Generate JWT token
        $token = JWTAuth::fromUser($user);

        $this->info(ucfirst($role) . ' user created successfully!');
        $this->line('Email: ' . $email);
        $this->line('Password: ' . $password);
        $this->line('JWT Token: ' . $token);

        return 0;
    }
}
