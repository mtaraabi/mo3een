<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Saves a user's profile photo as a small square WebP on the public disk.
 *
 * Every upload gets a new file name, so the photo's URL changes whenever the photo does.
 * That lets browsers and Cloudflare keep a photo for a year without checking back,
 * so it is downloaded once no matter how many tasks it appears on.
 */
class AvatarUploader
{
    public function __construct(private ?ImageCompressor $compressor = null)
    {
        $this->compressor ??= ImageCompressor::fromConfig();
    }

    /**
     * Validation rules for the uploaded photo.
     *
     * @return array<int, string>
     */
    public static function rules(): array
    {
        $extensions = implode(',', config('avatars.extensions'));

        return ['required', 'file', 'max:'.config('avatars.max_kb'), 'mimes:'.$extensions, 'extensions:'.$extensions];
    }

    /**
     * @throws InvalidArgumentException when the photo cannot be opened or is too large to process.
     */
    public function store(User $user, UploadedFile $file): void
    {
        $contents = $this->compressor->square(
            $file->getRealPath(),
            (string) $file->getMimeType(),
            config('avatars.size'),
            config('avatars.quality'),
        );

        $path = config('avatars.directory').'/'.$user->id.'-'.Str::lower(Str::random(10)).'.webp';
        Storage::disk(config('avatars.disk'))->put($path, $contents, 'public');

        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        $this->deleteFile($previous);
    }

    public function remove(User $user): void
    {
        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => null])->save();

        $this->deleteFile($previous);
    }

    public function deleteFile(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(config('avatars.disk'))->delete($path);
        }
    }
}
