<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Tasks\Drawer;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Support\AttachmentUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_a_photo_is_shrunk_and_saved_as_webp(): void
    {
        $task = Task::factory()->create();
        $photo = $this->photo('بوابة الدفع.jpg', 3000, 2000);

        $this->drawerFor($task->project->owner, $task)->set('upload', $photo);

        $attachment = $task->attachments()->sole();
        $this->assertSame('بوابة الدفع.webp', $attachment->name);
        $this->assertSame('image/webp', $attachment->mime_type);
        $this->assertSame([1920, 1280], [$attachment->width, $attachment->height]);
        $this->assertLessThan($attachment->original_size, $attachment->size);
        $this->assertSame($attachment->size, Storage::disk('local')->size($attachment->path));
        $this->assertStringStartsWith('attachments/'.$task->project_id.'/'.$task->id.'/', $attachment->path);
        $this->assertSame('أرفق بوابة الدفع.webp', $task->activities()->value('description'));
    }

    public function test_a_small_screenshot_keeps_its_size_and_is_still_compressed(): void
    {
        $task = Task::factory()->create();

        $this->drawerFor($task->project->owner, $task)->set('upload', $this->photo('screen.png', 800, 500, 'png'));

        $attachment = $task->attachments()->sole();
        $this->assertSame([800, 500], [$attachment->width, $attachment->height]);
        $this->assertSame('image/webp', $attachment->mime_type);
    }

    public function test_a_document_is_stored_as_it_is(): void
    {
        $task = Task::factory()->create();
        $pdf = UploadedFile::fake()->createWithContent('المتطلبات.pdf', self::PDF);

        $this->drawerFor($task->project->owner, $task)->set('upload', $pdf);

        $attachment = $task->attachments()->sole();
        $this->assertSame('المتطلبات.pdf', $attachment->name);
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertSame(self::PDF, Storage::disk('local')->get($attachment->path));
    }

    public function test_a_file_over_two_megabytes_is_refused(): void
    {
        $task = Task::factory()->create();
        $big = UploadedFile::fake()->createWithContent('كبير.pdf', self::PDF.str_repeat('x', 2100 * 1024));

        $this->drawerFor($task->project->owner, $task)->set('upload', $big)->assertHasErrors('upload');

        $this->assertSame(0, Attachment::count());
        $this->assertFalse(validator(['file' => $this->realFile('كبير.pdf', self::PDF.str_repeat('x', 2100 * 1024))], ['file' => AttachmentUploader::rules()])->passes());
    }

    public function test_files_that_can_carry_scripts_are_refused(): void
    {
        $task = Task::factory()->create();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $html = UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>');

        $this->drawerFor($task->project->owner, $task)
            ->set('upload', $svg)
            ->set('upload', $html)
            ->assertDispatched('toast');

        $this->assertSame(0, Attachment::count());
    }

    public function test_the_file_type_is_checked_from_its_contents_not_its_name(): void
    {
        $rules = ['file' => AttachmentUploader::rules()];

        $this->assertTrue(validator(['file' => $this->realFile('spec.pdf', self::PDF)], $rules)->passes());
        $this->assertFalse(validator(['file' => $this->realFile('invoice.pdf', '<?php echo "hi";')], $rules)->passes());
    }

    public function test_a_task_holds_a_limited_number_of_files(): void
    {
        config(['attachments.max_per_task' => 2]);
        $task = Task::factory()->create();
        Attachment::factory()->count(2)->for($task)->create();

        $this->drawerFor($task->project->owner, $task)
            ->set('upload', UploadedFile::fake()->createWithContent('third.pdf', self::PDF))
            ->assertDispatched('toast');

        $this->assertSame(2, $task->attachments()->count());
    }

    public function test_a_viewer_cannot_upload(): void
    {
        $task = Task::factory()->create();
        $viewer = $this->member($task->project, ProjectRole::Viewer);

        $this->drawerFor($viewer, $task)
            ->set('upload', UploadedFile::fake()->createWithContent('a.pdf', self::PDF))
            ->assertForbidden();

        $this->assertSame(0, Attachment::count());
    }

    public function test_only_people_who_can_see_the_project_can_open_a_file(): void
    {
        $project = Project::factory()->private()->create();
        $task = Task::factory()->for($project)->create();
        $member = $this->member($project, ProjectRole::Member);
        $attachment = $this->storedPdf($task, $project->owner);

        $this->actingAs($member)->get($attachment->url())
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($member)->get($attachment->url(download: true))
            ->assertOk()
            ->assertHeader('Content-Disposition', "attachment; filename=almttlbat.pdf; filename*=utf-8''".rawurlencode('المتطلبات.pdf'));

        $this->actingAs($this->superAdmin())->get($attachment->url())->assertForbidden();

        auth()->logout();
        $this->get($attachment->url())->assertRedirect(route('login'));
    }

    public function test_the_uploader_and_the_project_owner_can_delete_but_other_members_cannot(): void
    {
        $task = Task::factory()->create();
        $uploader = $this->member($task->project, ProjectRole::Member);
        $colleague = $this->member($task->project, ProjectRole::Member);
        $first = $this->storedPdf($task, $uploader);
        $second = $this->storedPdf($task, $uploader);

        $this->drawerFor($colleague, $task)->call('deleteAttachment', $first->id)->assertForbidden();

        $this->drawerFor($uploader, $task)->call('deleteAttachment', $first->id);
        $this->drawerFor($task->project->owner, $task)->call('deleteAttachment', $second->id);

        $this->assertSame(0, Attachment::count());
        Storage::disk('local')->assertMissing([$first->path, $second->path]);
    }

    public function test_deleting_a_task_or_a_project_removes_the_files(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create();
        $other = Task::factory()->for($project)->create();
        $first = $this->storedPdf($task, $project->owner);
        $second = $this->storedPdf($other, $project->owner);

        $task->delete();
        Storage::disk('local')->assertMissing($first->path);
        Storage::disk('local')->assertExists($second->path);

        $project->delete();
        Storage::disk('local')->assertMissing($second->path);
        $this->assertSame(0, Attachment::count());
    }

    public function test_the_drawer_shows_the_files_and_the_list_shows_a_count(): void
    {
        $task = Task::factory()->create(['title' => 'مهمة فيها ملف']);
        $this->storedPdf($task, $task->project->owner);

        $this->actingAs($task->project->owner)
            ->get(route('projects.show', ['project' => $task->project, 'task' => $task->id]))
            ->assertOk()
            ->assertSee('المتطلبات.pdf')
            ->assertSee('PDF');
    }

    private function drawerFor(User $user, Task $task): Testable
    {
        return Livewire::actingAs($user)->test(Drawer::class)->call('open', $task->id);
    }

    private function member(Project $project, ProjectRole $role): User
    {
        $employee = Role::factory()->create();
        $employee->syncPermissions(['projects.view', 'tasks.view', 'tasks.create', 'tasks.update']);
        $user = User::factory()->for($employee)->create();
        $project->members()->attach($user, ['role' => $role->value]);

        return $user;
    }

    private function storedPdf(Task $task, User $user): Attachment
    {
        $path = Attachment::directoryFor($task).'/'.fake()->uuid().'.pdf';
        Storage::disk('local')->put($path, self::PDF);

        return Attachment::factory()->for($task)->for($user)->create([
            'path' => $path,
            'name' => 'المتطلبات.pdf',
            'disk' => 'local',
            'size' => strlen(self::PDF),
            'original_size' => strlen(self::PDF),
        ]);
    }

    /**
     * A real file on disk, so its type is read from its contents like in production.
     */
    private function realFile(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'att');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, null, null, true);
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
