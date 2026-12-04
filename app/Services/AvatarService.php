<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Developer 1: profile pictures. Every upload is cropped to a square and
 * saved as a small JPEG (320 x 320, usually 20-40 KB), so pages stay light
 * on mobile data whatever size the phone photo was.
 */
class AvatarService
{
    public const SIZE = 320;

    public function set(User $user, UploadedFile $file): void
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new BusinessRuleException('We could not read that picture. Try a JPG or PNG photo.', 'avatar');
        }

        $source = $this->canResize($info[2]) ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if ($source === false) {
            // This PHP has no GD support for the format (common on some Windows installs):
            // keep the picture as it is rather than failing. The page shows it cropped to a circle.
            $this->store($user, (string) file_get_contents($file->getRealPath()), image_type_to_extension($info[2], false));

            return;
        }

        $source = $this->upright($source, $file);
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255)); // transparent PNGs get a white background
        imagecopyresampled($square, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($square, null, 82);
        $jpeg = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($square);

        $this->store($user, $jpeg, 'jpg');
    }

    private function store(User $user, string $contents, string $extension): void
    {
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        $path = "avatars/{$user->id}-".Str::random(10).".{$extension}";
        Storage::disk('public')->put($path, $contents);

        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }
    }

    public function remove(User $user): void
    {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }
    }

    /** Whether this PHP's GD can open the format (Windows builds sometimes lack JPEG or WebP). */
    private function canResize(int $type): bool
    {
        if (! function_exists('imagecreatefromstring')) {
            return false;
        }

        return match ($type) {
            IMAGETYPE_JPEG => (bool) (imagetypes() & IMG_JPG) && function_exists('imagejpeg'),
            IMAGETYPE_PNG => (bool) (imagetypes() & IMG_PNG) && function_exists('imagejpeg'),
            IMAGETYPE_WEBP => (bool) (imagetypes() & IMG_WEBP) && function_exists('imagejpeg'),
            default => false,
        };
    }

    /** Phone photos are often stored sideways with an EXIF note; turn them upright. */
    private function upright(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
