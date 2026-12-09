<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('my-tasks'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('تسجيل الدخول', false);
    }

    public function test_an_active_user_can_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'ahmed@rrt.sa']);

        Livewire::test(Login::class)
            ->set('email', 'ahmed@rrt.sa')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('my-tasks'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_deactivated_user_cannot_sign_in(): void
    {
        User::factory()->create(['email' => 'old@rrt.sa', 'is_active' => false]);

        Livewire::test(Login::class)
            ->set('email', 'old@rrt.sa')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_deactivated_user_is_signed_out_on_the_next_request(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('my-tasks'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
