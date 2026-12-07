<?php

namespace App\Livewire\Admin\Tours\Concerns;

use Closure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use Throwable;

trait EditsFeaturedImage
{
    use WithFileUploads;

    public $featuredImage = null;

    public bool $removeFeaturedImage = false;

    protected function featuredImageRules(): array
    {
        return [
            'featuredImage' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/avif', 'max:5120', 'dimensions:max_width=4000,max_height=4000'],
            'removeFeaturedImage' => ['boolean'],
        ];
    }

    protected function saveWithFeaturedImage(Closure $save, ?string $sourcePath = null, string $sourceDisk = 's3'): void
    {
        $disk = Storage::disk('s3');
        $newPath = null;

        if ($this->featuredImage) {
            if ($this->featuredImage->getMimeType() === 'image/avif') {
                $path = 'tour-covers/'.Str::uuid().'.jpg';
                $newPath = $disk->put($path, $this->convertAvifToJpeg()) ? $path : false;
            } else {
                $newPath = $this->featuredImage->store('tour-covers', 's3');
            }
        } elseif (! $this->removeFeaturedImage && $sourcePath) {
            $source = Storage::disk($sourceDisk);
            if ($source->exists($sourcePath)) {
                $copyPath = 'tour-covers/'.Str::uuid().'.'.pathinfo($sourcePath, PATHINFO_EXTENSION);
                $stream = $source->readStream($sourcePath);
                try {
                    $newPath = is_resource($stream) && $disk->put($copyPath, $stream) ? $copyPath : false;
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }
        }

        if ($newPath === false) {
            throw ValidationException::withMessages(['featuredImage' => 'The featured image could not be saved. Please try again.']);
        }

        try {
            $save($newPath);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $disk->delete($newPath);
            }

            throw $exception;
        }
    }

    private function convertAvifToJpeg(): string
    {
        $input = $this->featuredImage->getRealPath();

        if (function_exists('imagecreatefromavif')) {
            $image = @imagecreatefromavif($input);
            if ($image) {
                ob_start();
                $written = imagejpeg($image, null, 90);
                $jpeg = ob_get_clean();

                if ($written && $jpeg !== '') {
                    return $jpeg;
                }
            }
        } else {
            $process = new Process([
                'ffmpeg', '-nostdin', '-hide_banner', '-loglevel', 'error',
                '-i', $input, '-frames:v', '1', '-q:v', '3', '-f', 'image2pipe', '-vcodec', 'mjpeg', 'pipe:1',
            ], timeout: 15);

            try {
                if ($process->run() === 0 && $process->getOutput() !== '') {
                    return $process->getOutput();
                }
            } catch (ExceptionInterface) {
                // Use a validation error if the runtime cannot decode the upload.
            }
        }

        throw ValidationException::withMessages([
            'featuredImage' => 'This AVIF could not be converted for the PDF. Try another image or upload a JPEG or PNG.',
        ]);
    }
}
