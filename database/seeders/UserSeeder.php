<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Reads credentials from:
     *  - SEED_SUPERADMIN_EMAIL
     *  - SEED_SUPERADMIN_PASSWORD
     *  - SEED_SUPERADMIN_NAME
     *
     * Falls back to sensible defaults if those env vars are not set.
     */
    public function run()
    {
        $email = env('SEED_SUPERADMIN_EMAIL', default: 'techevo404@gmail.com');
        $password = env('SEED_SUPERADMIN_PASSWORD', default: 'aliceSecret');
        $name = env('SEED_SUPERADMIN_NAME', 'Super Admin');

        // Create or update user
        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                // keep a textual role column if your app uses it
                'role' => 'superadmin',
                'is_active' => 1,
            ]);

            $this->command->info("Created superadmin user: {$email}");
        } else {
            $user->update([
                'name' => $name,
                'role' => 'superadmin',
                'is_active' => 1,
            ]);
            $this->command->info("Updated existing user to superadmin: {$email}");
        }

        // Ensure a Role record exists and attach it to the user.
        // This is defensive: different apps may store roles differently.
        try {
            $role = Role::firstOrCreate(['name' => 'superadmin']);
            if (method_exists($user, 'roles')) {
                // syncWithoutDetaching so we don't remove other roles
                $user->roles()->syncWithoutDetaching([$role->id]);
                $this->command->info("Assigned Role 'superadmin' (role_id: {$role->id}) to user.");
            } else {
                $this->command->warn('User model has no roles() relation — skipped attaching Role model.');
            }
        } catch (\Throwable $e) {
            $this->command->warn('Could not create/attach Role model: '.$e->getMessage());
        }

        // Optionally create a personal access token (useful for curl/testing).
        try {
            if (method_exists($user, 'createToken')) {
                $token = $user->createToken('seed-token-'.Str::random(8))->plainTextToken;
                $this->command->info("Personal access token (store this securely): {$token}");
            }
        } catch (\Throwable $e) {
            // Not fatal
        }
    }
}
