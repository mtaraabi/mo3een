<?php

namespace Tests\Feature;

use App\Enums\Theme;
use App\Livewire\ThemeSwitcher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The light/dark switcher at the bottom of the sidebar.
 */
class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_follow_the_device(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertSame(Theme::System, $user->theme);
    }

    public function test_choosing_a_theme_saves_it_for_the_user_and_applies_it_at_once(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ThemeSwitcher::class)
            ->call('setTheme', 'dark')
            ->assertSet('theme', 'dark');

        $this->assertSame(Theme::Dark, $user->fresh()->theme);
    }

    public function test_an_unknown_theme_is_rejected(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ThemeSwitcher::class)
            ->call('setTheme', 'purple')
            ->assertStatus(422);

        $this->assertSame(Theme::System, $user->fresh()->theme);
    }

    public function test_the_saved_theme_is_applied_in_the_page_head_before_it_paints(): void
    {
        $user = User::factory()->create(['theme' => Theme::Dark]);

        $this->actingAs($user)
            ->get(route('my-tasks'))
            ->assertOk()
            ->assertSee("window.applyTheme('dark')", false)
            ->assertSee('المظهر');
    }

    public function test_the_login_page_follows_the_device(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee("window.applyTheme('system')", false);
    }
}
