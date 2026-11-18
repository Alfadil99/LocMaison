<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageStorage
{
    public static function store(UploadedFile $file, string $directory): string
    {
        $bytes = file_get_contents($file->getRealPath());
        $source = $bytes === false ? false : @imagecreatefromstring($bytes);
        if ($source === false) return $file->store($directory, 'public');

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 1920 / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $optimized = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($optimized, 255, 255, 255);
        imagefill($optimized, 0, 0, $white);
        imagecopyresampled($optimized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        ob_start();
        imagejpeg($optimized, null, 82);
        $output = ob_get_clean();
        imagedestroy($source);
        imagedestroy($optimized);

        $path = $directory.'/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $output);
        return $path;
    }
}
