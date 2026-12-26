<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Uploads kept directly under public/, so they do not depend on the
 * public/storage symlink.
 */
trait StoresPublicFiles
{
    protected function storePublicFile(UploadedFile $file, string $directory): string
    {
        // The extension comes from the file's content, never from its name, so a
        // renamed script cannot end up executable inside public/
        $filename = uniqid() . '.' . $file->extension();
        $file->move(public_path($directory), $filename);

        return $directory . '/' . $filename;
    }

    /**
     * Delete an upload, whichever location it was saved to over time.
     */
    protected function deletePublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (is_file(public_path($path))) {
            @unlink(public_path($path));
        }

        Storage::disk('public')->delete($path);
        Storage::disk('local')->delete($path);
    }
}
