<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Profile photos: kept private, shown only to signed-in users. */
class AvatarController extends Controller
{
    private const DISK = 'local';

    private const SIZE = 400;

    public function show(User $user): Response
    {
        abort_unless($user->avatar_path !== null && Storage::disk(self::DISK)->exists($user->avatar_path), 404);

        return response((string) Storage::disk(self::DISK)->get($user->avatar_path), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ]);

        $user = $request->user();
        $jpeg = $this->square($request->file('avatar'));
        $path = 'avatars/'.$user->id.'-'.bin2hex(random_bytes(6)).'.jpg';

        $this->forget($user);
        Storage::disk(self::DISK)->put($path, $jpeg);
        $user->forceFill(['avatar_path' => $path])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile photo saved.')]);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->forget($request->user());
        $request->user()->forceFill(['avatar_path' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile photo removed.')]);

        return back();
    }

    private function forget(User $user): void
    {
        if ($user->avatar_path !== null) {
            Storage::disk(self::DISK)->delete($user->avatar_path);
        }
    }

    /** Centre-crops to a square and re-encodes, which also drops camera metadata. */
    private function square(UploadedFile $file): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        abort_if($image === false, 422);

        // Phones store the rotation in EXIF rather than in the pixels.
        $exif = $file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data') ? @exif_read_data($file->getRealPath()) : false;
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        $image = $angle !== 0 ? (imagerotate($image, $angle, 0) ?: $image) : $image;

        $side = min(imagesx($image), imagesy($image));
        $target = imagecreatetruecolor(self::SIZE, self::SIZE);
        // JPEG has no transparency: put transparent pictures on white.
        imagefill($target, 0, 0, (int) imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $image, 0, 0, intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($target, null, 85);

        return (string) ob_get_clean();
    }
}
