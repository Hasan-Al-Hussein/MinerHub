<?php

namespace App\Http\Controllers;

use App\Actions\StoreAvatar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function updateAvatar(Request $request, StoreAvatar $storeAvatar): RedirectResponse
    {
        $request->validate([
            'avatar' => [
                'required', 'file', 'max:2048',
                // Content-sniffed server-side (finfo), not the browser-supplied MIME type.
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'dimensions:min_width=64,min_height=64,max_width=3000,max_height=3000',
            ],
        ]);

        $storeAvatar($request->user(), $request->file('avatar'));

        return back()->with('status', 'Profile picture updated.');
    }

    /** Serves only the authenticated user's own avatar, always as a JPEG that browsers may not sniff. */
    public function showAvatar(Request $request): BinaryFileResponse
    {
        $path = $request->user()->avatar_path;
        $disk = Storage::disk(StoreAvatar::DISK);

        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
