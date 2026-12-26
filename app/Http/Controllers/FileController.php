<?php

namespace App\Http\Controllers;

use App\Models\File;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function show(string $uuid)
    {
        $file = File::query()->where('uuid', $uuid)->firstOrFail();

        if (!Storage::disk($file->disk)->exists($file->path)) {
            abort(404);
        }

        return Storage::disk($file->disk)->response($file->path, headers: [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
