<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ExecutiveAccountSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $user = User::firstOrCreate(
            ['email' => 'macy.guido@globaltronics.net'],
            [
                'name' => 'Macy Guido Lee',
                'password' => Hash::make(Str::random(64)),
            ],
        );

        $role = Role::where('slug', 'executive')->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->command?->info(
            'Executive account provisioned. Macy can use Forgot Password to set a password.'
        );
    }
}
