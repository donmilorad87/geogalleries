<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Re-encodes uploaded photos with GD: EXIF rotation applied, longest side capped, WebP output.
 * Re-encoding also drops every EXIF field (camera GPS included), so originals are never published.
 * The full-size photo is kept as a JPEG on the private `local` disk: the store sells it, the site never shows it.
 */
class ImageStore
{
    public const MAX_SIDE = 1920;

    public const THUMB_SIDE = 480;

    // A decoded image costs ~4 bytes per pixel (+ a rotated copy for sideways JPEGs): 24 MP ≈ 100–200 MB peak,
    // which leaves room for a few concurrent uploads. Every phone camera (12–24 MP output) fits.
    private const MAX_PIXELS = 24_000_000;

    private const QUALITY = 82;

    private const ORIGINAL_QUALITY = 92;

    /** @return array{path: string, thumb_path: string, original_path: string, width: int, height: int} */
    public function store(UploadedFile $file, string $directory): array
    {
        $original = $this->decode($file);
        $full = $this->fit($original, self::MAX_SIDE);
        $thumb = $this->fit($full, self::THUMB_SIDE);
        $name = $directory.'/'.Str::uuid();

        return [
            'path' => $this->write($full, "{$name}.webp"),
            'thumb_path' => $this->write($thumb, "{$name}-thumb.webp"),
            'original_path' => $this->writeOriginal($original, "{$name}-original.jpg"),
            'width' => imagesx($full),
            'height' => imagesy($full),
        ];
    }

    private function writeOriginal(GdImage $image, string $path): string
    {
        ob_start();
        $encoded = imagejpeg($image, null, self::ORIGINAL_QUALITY);
        $bytes = ob_get_clean();
        if (! $encoded || $bytes === false || $bytes === '') {
            throw new RuntimeException("JPEG encoding failed for {$path}.");
        }
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException("Could not write {$path} to the private disk.");
        }

        return $path;
    }

    private function decode(UploadedFile $file): GdImage
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['images' => __('Each photo must be a JPEG, PNG or WebP image of at most 24 megapixels.')]);
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
            default => false,
        };
        if ($image === false) {
            throw ValidationException::withMessages(['images' => __('Each photo must be a JPEG, PNG or WebP image of at most 24 megapixels.')]);
        }

        return $info[2] === IMAGETYPE_JPEG ? $this->orient($image, $file->getRealPath()) : $image;
    }

    /** Phones store photos sideways and set an EXIF Orientation tag; bake the rotation into the pixels. */
    private function orient(GdImage $image, string $path): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);

        return $rotated === false ? $image : $rotated;
    }

    private function fit(GdImage $source, int $maxSide): GdImage
    {
        [$width, $height] = [imagesx($source), imagesy($source)];
        $scale = min(1, $maxSide / max($width, $height));
        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        if ($target === false) {
            throw new RuntimeException('GD could not allocate the resized image.');
        }
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        return $target;
    }

    private function write(GdImage $image, string $path): string
    {
        ob_start();
        $encoded = imagewebp($image, null, self::QUALITY);
        $bytes = ob_get_clean();
        if (! $encoded || $bytes === false || $bytes === '') {
            throw new RuntimeException("WebP encoding failed for {$path}.");
        }
        if (! Storage::disk('public')->put($path, $bytes)) {
            throw new RuntimeException("Could not write {$path} to the public disk.");
        }

        return $path;
    }
}
