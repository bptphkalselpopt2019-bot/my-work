<?php

namespace Database\Seeders\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates demo accounts with a unique, high-entropy password.
 *
 * Existing accounts are never overwritten: seeders must be safe to run on a
 * populated database. A generated password is not printed by default; set
 * SIMBPT_SEED_PRINT_PASSWORD=true only in an isolated local environment when
 * a fresh seed needs an interactive login.
 */
trait GeneratesSecureDemoUsers
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function firstOrCreateDemoUser(string $email, array $attributes): User
    {
        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            return $existing;
        }

        $password = Str::password(32, true, true, true, false);

        $user = User::query()->create(array_merge([
            'email' => $email,
            'password' => Hash::make($password),
            'role' => User::ROLE_PETUGAS,
            'is_active' => true,
            'must_change_password' => true,
            'email_verified_at' => now(),
        ], $attributes));

        if (app()->environment('local')
            && filter_var(env('SIMBPT_SEED_PRINT_PASSWORD', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->command?->warn(sprintf(
                'Akun demo baru %s dibuat dengan password generated (tampil sekali, tidak disimpan dalam seeder).',
                $email,
            ));
            $this->command?->line($password);
        }

        return $user;
    }
}
