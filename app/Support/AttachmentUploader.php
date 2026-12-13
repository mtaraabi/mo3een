<?php

namespace App\Support;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Stores an uploaded file on a task. Photos and screenshots are compressed first
 * (see ImageCompressor); other files are stored as they are.
 */
class AttachmentUploader
{
    public function __construct(
        private User $user,
        private ?ImageCompressor $compressor = null,
    ) {
        $this->compressor ??= ImageCompressor::fromConfig();
    }

    /**
     * Validation rules for one uploaded file.
     *
     * @return array<int, string>
     */
    public static function rules(): array
    {
        $extensions = implode(',', config('attachments.extensions'));

        return ['required', 'file', 'max:'.config('attachments.max_kb'), 'mimes:'.$extensions, 'extensions:'.$extensions];
    }

    /**
     * @throws InvalidArgumentException when an image cannot be opened or is too large to process.
     */
    public function store(Task $task, UploadedFile $file): Attachment
    {
        $disk = config('attachments.disk');
        $directory = Attachment::directoryFor($task);
        $mimeType = (string) $file->getMimeType();
        $name = $this->cleanName($file->getClientOriginalName());
        $extension = strtolower($file->getClientOriginalExtension()) ?: (string) $file->guessExtension();

        $compressed = ImageCompressor::canCompress($mimeType)
            ? $this->compressor->compress($file->getRealPath(), $mimeType)
            : null;

        if ($compressed !== null) {
            $path = $directory.'/'.Str::uuid().'.webp';
            Storage::disk($disk)->put($path, $compressed['contents']);

            $attributes = [
                'path' => $path,
                'name' => pathinfo($name, PATHINFO_FILENAME).'.webp',
                'mime_type' => 'image/webp',
                'size' => strlen($compressed['contents']),
                'width' => $compressed['width'],
                'height' => $compressed['height'],
            ];
        } else {
            $dimensions = str_starts_with($mimeType, 'image/') ? @getimagesize($file->getRealPath()) : false;

            $attributes = [
                'path' => $file->storeAs($directory, Str::uuid().'.'.$extension, $disk),
                'name' => $name,
                'mime_type' => $mimeType,
                'size' => $file->getSize(),
                'width' => $dimensions[0] ?? null,
                'height' => $dimensions[1] ?? null,
            ];
        }

        $attachment = $task->attachments()->create($attributes + [
            'user_id' => $this->user->id,
            'disk' => $disk,
            'original_size' => $file->getSize(),
        ]);

        $task->logActivity($this->user, 'أرفق '.$attachment->name);

        return $attachment;
    }

    /**
     * Keep the name readable but safe to show and to send back in a download header.
     */
    private function cleanName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', $name) ?? '';
        $name = trim($name) ?: 'ملف';

        if (mb_strlen($name) > 150) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 140).($extension !== '' ? '.'.$extension : '');
        }

        return $name;
    }
}
