<?php

namespace Tests\Feature;

use App\Livewire\Profile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_a_photo_is_cropped_to_a_small_square_webp(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Profile::class)
            ->set('photo', $this->photo('أنا.jpg', 1600, 1200))
            ->assertHasNoErrors()
            ->assertRedirect(route('profile'));

        $path = $user->fresh()->avatar_path;
        $this->assertMatchesRegularExpression('#^avatars/'.$user->id.'-[a-z0-9]{10}\.webp$#', $path);
        Storage::disk('public')->assertExists($path);

        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([256, 256, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->assertLessThan(40 * 1024, Storage::disk('public')->size($path));
        $this->assertSame('تم تحديث صورتك', session('toast'));
    }

    public function test_a_tiny_photo_is_not_blown_up(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Profile::class)->set('photo', $this->photo('small.png', 120, 90, 'png'));

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($user->fresh()->avatar_path));
        $this->assertSame([90, 90], [$width, $height]);
    }

    public function test_a_new_photo_gets_a_new_url_and_the_old_file_is_deleted(): void
    {
        $user = User::factory()->create();
        $profile = Livewire::actingAs($user)->test(Profile::class);

        $profile->set('photo', $this->photo('one.jpg', 400, 400));
        $first = $user->fresh()->avatar_path;

        $profile->set('photo', $this->photo('two.jpg', 400, 400));
        $second = $user->fresh()->avatar_path;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_the_photo_can_be_removed(): void
    {
        $user = User::factory()->create();
        $profile = Livewire::actingAs($user)->test(Profile::class)->set('photo', $this->photo('me.jpg', 300, 300));
        $path = $user->fresh()->avatar_path;

        $profile->call('removePhoto');

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_files_that_are_not_photos_are_refused(): void
    {
        $user = User::factory()->create();
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        Livewire::actingAs($user)->test(Profile::class)
            ->set('photo', $svg)->assertHasErrors('photo')
            ->set('photo', UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'))->assertHasErrors('photo');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_photo_over_two_megabytes_is_refused(): void
    {
        $user = User::factory()->create();
        $big = UploadedFile::fake()->image('big.jpg')->size(2100);

        Livewire::actingAs($user)->test(Profile::class)->set('photo', $big)->assertHasErrors('photo');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_a_broken_image_shows_an_error_instead_of_crashing(): void
    {
        $user = User::factory()->create();
        $broken = UploadedFile::fake()->createWithContent('broken.jpg', "\xFF\xD8\xFF\xE0".str_repeat('x', 500));

        Livewire::actingAs($user)->test(Profile::class)->set('photo', $broken)->assertHasErrors('photo');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_the_photo_shows_wherever_the_user_appears_and_initials_otherwise(): void
    {
        $task = Task::factory()->create(['title' => 'تصميم الشعار']);
        $withPhoto = User::factory()->create(['name' => 'محمد العرابي']);
        $withPhoto->forceFill(['avatar_path' => 'avatars/'.$withPhoto->id.'-abc.webp'])->save();
        $withoutPhoto = User::factory()->create(['name' => 'فيصل شعبان']);
        $task->assignees()->attach([$withPhoto->id, $withoutPhoto->id]);

        $this->actingAs($task->project->owner)
            ->get(route('projects.show', ['project' => $task->project, 'view' => 'list']))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($withPhoto->avatar_path))
            ->assertSee('loading="lazy"', false)
            ->assertSee('فش');

        $this->actingAs($withPhoto)->get(route('profile'))->assertOk()
            ->assertSee(Storage::disk('public')->url($withPhoto->avatar_path))
            ->assertSee('تغيير الصورة');
    }

    public function test_deleting_a_user_deletes_their_photo(): void
    {
        $user = User::factory()->create();
        Livewire::actingAs($user)->test(Profile::class)->set('photo', $this->photo('me.jpg', 300, 300));
        $path = $user->fresh()->avatar_path;

        $user->fresh()->delete();

        Storage::disk('public')->assertMissing($path);
    }

    private function photo(string $name, int $width, int $height, string $type = 'jpeg'): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);

        for ($x = 0; $x < $width; $x += 40) {
            imagefilledrectangle($image, $x, 0, $x + 39, $height, imagecolorallocate($image, $x % 256, ($x * 3) % 256, 120));
        }

        ob_start();
        $type === 'png' ? imagepng($image) : imagejpeg($image, null, 92);

        return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
    }
}
