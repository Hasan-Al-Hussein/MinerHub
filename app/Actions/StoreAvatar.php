<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Decodes an already-validated upload with GD and re-encodes it as a fresh 256x256 JPEG.
 * Only decoded pixels survive: metadata, appended bytes and embedded scripts are discarded.
 * The result is stored on the private "local" disk (storage/app/private) under a random name.
 */
class StoreAvatar
{
    public const SIZE = 256;

    public const DISK = 'local';

    public function __invoke(User $user, UploadedFile $file): void
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw ValidationException::withMessages(['avatar' => 'The image could not be decoded.']);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled(
            $canvas, $source, 0, 0,
            intdiv($width - $side, 2), intdiv($height - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        ob_start();
        $encoded = imagejpeg($canvas, null, 85);
        $jpeg = (string) ob_get_clean();

        $path = 'avatars/'.Str::uuid().'.jpg';
        $disk = Storage::disk(self::DISK);

        if (! $encoded || $jpeg === '' || ! $disk->put($path, $jpeg)) {
            throw ValidationException::withMessages(['avatar' => 'The picture could not be saved. Please try again.']);
        }

        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous) {
            $disk->delete($previous);
        }
    }
}
