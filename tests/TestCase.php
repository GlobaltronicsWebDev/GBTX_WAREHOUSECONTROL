<?php

namespace Tests;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Models\WarehouseLocation;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function userWithRbacRole(string $code = 'ADMIN'): User
    {
        $role = Role::query()->where('code', $code)->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $role->id,
            'department_id' => $role->department_id,
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    protected function assignWarehouseBranch(User $user, WarehouseLocation $warehouseLocation): Branch
    {
        $branch = Branch::query()->updateOrCreate(
            ['name' => $warehouseLocation->name],
            ['warehouse_location_id' => $warehouseLocation->id],
        );

        $user->branches()->syncWithoutDetaching([$branch->id]);

        return $branch;
    }
}
