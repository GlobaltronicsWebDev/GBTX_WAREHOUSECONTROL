<?php

namespace Tests\Feature;

use App\Mail\MyTestEmail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TestEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_admin_can_send_a_renderable_test_email(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        Mail::fake();

        $this->actingAs($admin)->post(route('admin.test-email.send'))
            ->assertRedirect(route('admin.test-email'))
            ->assertSessionHas('status', 'Test email accepted for delivery.');

        Mail::assertSent(MyTestEmail::class, function (MyTestEmail $mail): bool {
            return $mail->hasTo('mark.estoesta@globaltronics.net')
                && str_contains($mail->render(), 'Hello there');
        });
    }

    public function test_visiting_test_email_page_does_not_send_email(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        Mail::fake();

        $this->actingAs($admin)->get(route('admin.test-email'))->assertSee('Send test email');

        Mail::assertNothingSent();
    }

    public function test_unauthorized_users_cannot_send_test_emails(): void
    {
        $user = User::factory()->create();
        Mail::fake();

        $this->actingAs($user)->post(route('admin.test-email.send'))
            ->assertRedirect(route('admin.dashboard'));

        Mail::assertNothingSent();
    }
}
