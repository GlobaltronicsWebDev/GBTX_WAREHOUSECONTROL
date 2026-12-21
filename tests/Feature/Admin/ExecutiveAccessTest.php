<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ExecutiveAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_executive_account_seeder_is_repeatable_and_grants_the_requested_access(): void
    {
        $this->seed(ExecutiveAccountSeeder::class);

        $user = User::where('email', 'macy.guido@globaltronics.net')->firstOrFail();
        $passwordHash = $user->password;

        $this->assertSame('Macy Guido Lee', $user->name);
        $this->assertTrue($user->isExecutive());
        $this->assertTrue($user->canManageSettings());
        $this->assertFalse($user->canAccessAdminCredentials());
        $this->assertTrue($user->canApproveSrf());
        $this->assertTrue($user->canApproveProcurement());
        $this->assertFalse($user->isAdmin());

        $this->seed(ExecutiveAccountSeeder::class);

        $this->assertSame($passwordHash, $user->fresh()->password);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_only_executives_and_it_admins_can_access_credential_settings(): void
    {
        $this->seed(RoleSeeder::class);
        $executive = User::factory()->create();
        $executive->roles()->attach(Role::where('slug', 'executive')->firstOrFail());

        $this->actingAs($executive)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.settings.companies'));

        $this->actingAs($executive)
            ->get(route('admin.users.index'))
            ->assertOk();

        $this->get('/setup')->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.test-email'))->assertRedirect(route('admin.dashboard'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.users.index'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
