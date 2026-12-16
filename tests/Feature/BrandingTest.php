<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The Teamras favicons, app icons and web manifest in both layouts.
 */
class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_guest_layout_links_the_icons_and_manifest(): void
    {
        $this->assertBrandedHead($this->get(route('login'))->assertOk());
    }

    public function test_the_app_layout_links_the_icons_and_manifest(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertBrandedHead($this->get(route('my-tasks'))->assertOk());
    }

    public function test_every_manifest_icon_exists(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Teamras', $manifest['short_name']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    private function assertBrandedHead(TestResponse $response): void
    {
        $response
            ->assertSee('<title>', false)
            ->assertSee(config('app.name'), false)
            ->assertSee(asset('favicon.ico'), false)
            ->assertSee('media="(prefers-color-scheme: light)"', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('rel="manifest" href="'.asset('manifest.webmanifest').'"', false);

        foreach (['favicon.ico', 'icons/favicon.svg', 'icons/favicon-light.svg', 'icons/favicon-dark.svg', 'icons/favicon-32x32.png', 'icons/apple-touch-icon.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }
}
