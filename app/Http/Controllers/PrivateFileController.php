<?php

namespace App\Http\Controllers;

use App\Support\PrivateFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PrivateFileController extends Controller
{
    /**
     * Stream a file from the private disk. The route is authentication- and
     * signature-protected; PrivateFile::assertPath() adds a prefix allowlist.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();

        abort_if($user === null || ! $user->is_active, 403);

        $path = (string) $request->query('path', '');
        PrivateFile::assertPath($path);

        abort_unless(Storage::disk('local')->exists($path), 404);

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($path, basename($path), $headers);
        }

        return Storage::disk('local')->response($path, basename($path), $headers);
    }
}
