<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\Role;
use App\Models\SrfRequisition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_manager_can_create_and_review_a_project(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::factory()->create(['slug' => 'warehouse-admin']));

        $response = $this->actingAs($user)->post(route('admin.projects.store'), [
            'code' => 'prj-501',
            'name' => 'Warehouse expansion',
            'client' => 'Globaltronics',
            'status' => 'active',
            'start_date' => '2026-12-01',
            'target_date' => '2027-06-30',
            'notes' => 'Phase one',
        ]);

        $project = Project::query()->firstOrFail();
        $response->assertRedirect(route('admin.projects.show', $project));
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'code' => 'PRJ-501',
            'name' => 'Warehouse expansion',
            'created_by' => $user->id,
        ]);

        $this->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Warehouse expansion')
            ->assertSee('PRJ-501');
        $this->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Warehouse expansion');
        $this->get(route('admin.projects.create'))
            ->assertOk()
            ->assertSee('Create Project');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Link to project')
            ->assertSee('PRJ-501');
    }

    public function test_users_without_project_management_access_cannot_create_projects(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.projects.store'), [])
            ->assertForbidden();
    }

    public function test_srf_created_from_project_form_keeps_project_link_and_project_details(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::factory()->create(['slug' => 'warehouse-admin']));
        $project = Project::query()->create([
            'code' => 'PRJ-SRF-1',
            'name' => 'Linked project name',
            'client' => 'Linked client',
            'status' => 'active',
        ]);

        $this->actingAs($user)->post(route('admin.operations.installation.srf'), [
            'project_id' => $project->id,
            'project_name' => 'Untrusted submitted name',
            'client' => 'Untrusted submitted client',
            'items' => [[
                'item_model' => 'Manual request item',
                'quantity' => 2,
                'uom' => 'PCS',
            ]],
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('srf_requisitions', [
            'project_id' => $project->id,
            'project_name' => 'Linked project name',
            'client' => 'Linked client',
            'item_model' => 'Manual request item',
        ]);
        $this->assertSame($project->id, SrfRequisition::query()->value('project_id'));
    }
}
