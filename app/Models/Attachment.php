<?php

namespace App\Models;

use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file on a task. Stored privately under attachments/{project}/{task}/ and served
 * through the attachments.show route, which checks that the viewer can see the project.
 */
#[Fillable(['task_id', 'user_id', 'disk', 'path', 'name', 'mime_type', 'size', 'original_size', 'width', 'height'])]
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleted(function (Attachment $attachment): void {
            Storage::disk($attachment->disk)->delete($attachment->path);
        });
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function directoryFor(Task $task): string
    {
        return 'attachments/'.$task->project_id.'/'.$task->id;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Images and PDFs open in the browser; everything else downloads.
     */
    public function opensInBrowser(): bool
    {
        return $this->isImage() || $this->mime_type === 'application/pdf';
    }

    public function extension(): string
    {
        return mb_strtoupper(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    public function sizeLabel(): string
    {
        return self::formatSize($this->size);
    }

    public static function formatSize(int $bytes): string
    {
        return match (true) {
            $bytes >= 1024 * 1024 => round($bytes / 1024 / 1024, 1).' ميجا',
            $bytes >= 1024 => round($bytes / 1024).' كيلو',
            default => $bytes.' بايت',
        };
    }

    public function url(bool $download = false): string
    {
        return route('attachments.show', array_filter(['attachment' => $this->id, 'download' => $download ? 1 : null]));
    }
}
