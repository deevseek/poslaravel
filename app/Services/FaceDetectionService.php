<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FaceDetectionService
{
    public function detectFaces(string $base64Image): ?int
    {
        $detectorClass = $this->resolveDetectorClass();

        if ($detectorClass === null) {
            return null;
        }

        $path = $this->storeTempImage($base64Image);

        try {
            $result = $detectorClass::detect($path);
        } catch (\Throwable $exception) {
            Log::warning('Face detection failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return null;
        } finally {
            if ($path && file_exists($path)) {
                @unlink($path);
            }
        }

        if (is_int($result)) {
            return $result;
        }

        if (is_array($result)) {
            return count($result);
        }

        if (is_object($result) && method_exists($result, 'count')) {
            return $result->count();
        }

        return null;
    }

    private function resolveDetectorClass(): ?string
    {
        $facade = 'Freearhey\\FaceDetection\\Facades\\FaceDetection';
        $class = 'Freearhey\\FaceDetection\\FaceDetection';

        if (class_exists($facade)) {
            return $facade;
        }

        if (class_exists($class)) {
            return $class;
        }

        return null;
    }

    private function storeTempImage(string $base64Image): ?string
    {
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $base64Image, $matches) === 1) {
            $extension = match ($matches[1]) {
                'jpeg', 'jpg' => 'jpg',
                'webp' => 'webp',
                default => 'png',
            };
            $encodedImage = substr($base64Image, strpos($base64Image, ',') + 1);
        } else {
            $extension = 'jpg';
            $encodedImage = $base64Image;
        }

        $decodedImage = base64_decode($encodedImage, true);

        if ($decodedImage === false) {
            return null;
        }

        $path = storage_path('app/tmp/' . Str::uuid() . '.' . $extension);
        $directory = dirname($path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($path, $decodedImage);

        return $path;
    }
}
