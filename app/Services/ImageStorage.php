<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Single place for storing/removing product and category images (was copy-pasted 4 times). */
class ImageStorage
{
    public const DEFAULT = 'Default_image.jpg';

    /** Store an upload under a random, collision-free name and return the file name. */
    public function store(?UploadedFile $file, string $folder): string
    {
        if (! $file) {
            return self::DEFAULT;
        }

        $name = Str::uuid() . '.' . $file->extension();
        Storage::putFileAs("public/$folder", $file, $name);

        return $name;
    }

    /** Delete an image file, never touching the shared default image. */
    public function delete(?string $name, string $folder): void
    {
        if (! $name || strcasecmp($name, self::DEFAULT) === 0) {
            return;
        }

        Storage::delete("public/$folder/" . basename($name));
    }
}
