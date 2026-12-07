<?php

namespace App\Http\Controllers;

use App\Models\StoredFile;
use Symfony\Component\HttpFoundation\Response;

class StoredFileController extends Controller
{
    public function show(string $path): Response
    {
        abort_if(str_starts_with($path, 'message-attachments/'), 404);

        $file = StoredFile::query()->where('path', $path)->firstOrFail();

        return response($file->content, 200, [
            'Content-Type' => $file->mime_type ?: 'application/octet-stream',
            'Content-Length' => $file->size,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
