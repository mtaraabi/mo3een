<?php

namespace App\Support;

use GdImage;
use InvalidArgumentException;

/**
 * Shrinks photos and screenshots before they are stored: resizes them so the longest
 * side fits the configured size and re-saves them as WebP. A 2 MB phone photo usually
 * ends up around 150–300 KB. Re-saving also drops EXIF data such as GPS location.
 */
class ImageCompressor
{
    /**
     * Image types we re-encode. GIFs are kept as they are, so animations still play.
     */
    public const COMPRESSIBLE = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private int $maxDimension = 1920,
        private int $quality = 75,
        private int $maxPixels = 25_000_000,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            config('attachments.images.max_dimension'),
            config('attachments.images.quality'),
            config('attachments.images.max_pixels'),
        );
    }

    public static function canCompress(string $mimeType): bool
    {
        return in_array($mimeType, self::COMPRESSIBLE, true) && function_exists('imagewebp');
    }

    /**
     * Returns the compressed WebP bytes and size, or null when compressing would not make the file smaller.
     *
     * @return array{contents: string, width: int, height: int}|null
     *
     * @throws InvalidArgumentException when the file is not a readable image or is too large to open safely.
     */
    public function compress(string $path, string $mimeType): ?array
    {
        $source = $this->load($path, $mimeType);

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $this->maxDimension / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $image = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($image, null, $this->quality);
        $contents = (string) ob_get_clean();

        if ($contents === '' || ($scale === 1 && strlen($contents) >= filesize($path))) {
            return null;
        }

        return ['contents' => $contents, 'width' => $newWidth, 'height' => $newHeight];
    }

    /**
     * Crops the middle square of the image, scales it to $size × $size and returns the WebP bytes.
     * Used for profile photos, so a 2 MB phone photo becomes a 10–20 KB avatar.
     *
     * @throws InvalidArgumentException when the file is not a readable image or is too large to open safely.
     */
    public function square(string $path, string $mimeType, int $size, int $quality): string
    {
        $source = $this->load($path, $mimeType);

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $target = min($size, $side);

        $image = imagecreatetruecolor($target, $target);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $target, $target, $side, $side);

        ob_start();
        imagewebp($image, null, $quality);
        $contents = (string) ob_get_clean();

        if ($contents === '') {
            throw new InvalidArgumentException('could not encode image');
        }

        return $contents;
    }

    /**
     * Opens the image the right way up, refusing files that are not images or are too big to open safely.
     *
     * @throws InvalidArgumentException
     */
    private function load(string $path, string $mimeType): GdImage
    {
        $info = @getimagesize($path);

        if ($info === false) {
            throw new InvalidArgumentException('not an image');
        }

        [$width, $height] = $info;

        if ($width * $height > $this->maxPixels) {
            throw new InvalidArgumentException('image too large');
        }

        $this->ensureMemory();

        $source = $this->open($path, $mimeType) ?? throw new InvalidArgumentException('not an image');

        return $this->orient($source, $path, $mimeType);
    }

    /**
     * Opening a 24-megapixel photo takes about 100 MB of memory, more than PHP's usual limit.
     */
    private function ensureMemory(): void
    {
        $limit = ini_get('memory_limit');

        if ($limit !== '-1' && $this->toBytes((string) $limit) < 384 * 1024 * 1024) {
            ini_set('memory_limit', '384M');
        }
    }

    private function toBytes(string $value): int
    {
        $number = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function open(string $path, string $mimeType): ?GdImage
    {
        $image = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        return $image instanceof GdImage ? $image : null;
    }

    /**
     * Phone photos are often stored sideways with an EXIF note saying how to turn them.
     * Since re-saving drops that note, turn the pixels instead.
     */
    private function orient(GdImage $image, string $path, string $mimeType): GdImage
    {
        if ($mimeType !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
