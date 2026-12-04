<?php

namespace App\Services\Community;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Developer 1: photos for stories and community posts. Every photo is shrunk
 * so its longest side is 1080 px (light on mobile data). If this PHP cannot
 * read the format (some Windows installs), the original is kept as it is.
 */
class CommunityPhotos
{
    public const MAX_SIDE = 1080;

    /** Shrink the photo so its longest side is at most 1080 px, save it as a JPEG, return its path. */
    public function store(User $author, UploadedFile $photo, string $folder, string $field = 'photo'): string
    {
        $info = @getimagesize($photo->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new BusinessRuleException('We could not read that picture. Try a JPG or PNG photo.', $field);
        }

        $base = "{$folder}/{$author->id}-".Str::random(12);
        $source = $this->canResize($info[2]) ? @imagecreatefromstring((string) file_get_contents($photo->getRealPath())) : false;
        if ($source === false) {
            // No GD support for this format on this PHP (some Windows installs): keep the original.
            $extension = image_type_to_extension($info[2], false);
            $path = $base.'.'.($extension === 'jpeg' ? 'jpg' : $extension);
            Storage::disk('public')->put($path, (string) file_get_contents($photo->getRealPath()));

            return $path;
        }

        $source = $this->upright($source, $photo);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($resized, 0, 0, imagecolorallocate($resized, 17, 19, 21)); // transparent PNGs sit on the charcoal stage
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($resized, null, 80);
        $jpeg = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($resized);

        $path = $base.'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    private function canResize(int $type): bool
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return false;
        }

        return match ($type) {
            IMAGETYPE_JPEG => (bool) (imagetypes() & IMG_JPG),
            IMAGETYPE_PNG => (bool) (imagetypes() & IMG_PNG),
            IMAGETYPE_WEBP => (bool) (imagetypes() & IMG_WEBP),
            default => false,
        };
    }

    private function upright(\GdImage $image, UploadedFile $photo): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($photo->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($photo->getRealPath())['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
