<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WateringLogPhotoStorage
{
    public function diskFor(string $path): FilesystemAdapter
    {
        $disk = Storage::disk('local');

        return $disk->exists($path) ? $disk : Storage::disk('public');
    }

    public function delete(?string $path): void
    {
        if (filled($path) && ! $this->diskFor($path)->delete($path)) {
            report(new RuntimeException('水やり記録の写真を削除できませんでした。'));
        }
    }
}
