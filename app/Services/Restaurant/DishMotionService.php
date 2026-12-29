<?php

namespace App\Services\Restaurant;

use App\Models\Product;
use App\Support\DishMotion;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Saves the moving picture of a dish from the product page, light enough for a slow phone line. */
class DishMotionService
{
    /** Kept as it is when the server has no converter: anything larger would slow the menu. */
    private const LIGHT = 3 * 1024 * 1024;

    private const SIZE = 420;

    /** Slightly larger before the square is cut, as the disc hides the corners anyway. */
    private const CLOSER = 460;

    private const SECONDS = 12;

    /** Checks the fields before anything of the product is saved. */
    public function validate(Request $request): void
    {
        $request->validate([
            'motion_file' => ['nullable', 'file', 'mimes:gif,mp4,mov,webm', 'max:40960'],
            'motion_choice' => ['nullable', 'string', Rule::in(['', 'current', ...array_keys(DishMotion::choices())])],
            'motion_enabled' => ['nullable', 'boolean'],
        ], [
            'motion_file.mimes' => 'الصورة المتحركة يجب أن تكون GIF أو MP4 أو MOV أو WebM.',
            'motion_file.max' => 'حجم الصورة المتحركة يجب ألا يتجاوز 40 ميجابايت.',
            'motion_file.uploaded' => 'تعذر رفع الصورة المتحركة. قد يكون الملف أكبر مما يقبله الخادم.',
            'motion_file.file' => 'تعذر رفع الصورة المتحركة. أعد اختيار الملف.',
            'motion_choice.in' => 'اختر حركة من القائمة.',
        ]);
    }

    /** @return array{motion?: ?string, motion_enabled?: bool} what to save on the product */
    public function changes(Request $request, ?Product $product = null): array
    {
        if ($request->hasFile('motion_file')) {
            return ['motion' => $this->store($request->file('motion_file')), 'motion_enabled' => $request->boolean('motion_enabled', true)];
        }
        // Other pages save products without these fields; they leave the motion as it is.
        if (! $request->exists('motion_choice')) {
            return [];
        }
        $choice = (string) $request->input('motion_choice');

        return [
            'motion' => $choice === 'current' ? $product?->motion : DishMotion::readyPath($choice),
            'motion_enabled' => $request->boolean('motion_enabled', true),
        ];
    }

    /** Deletes an uploaded file that no dish uses any more. */
    public function forget(?string $path): void
    {
        if (! str_starts_with((string) $path, DishMotion::UPLOADS)
            || Product::withTrashed()->where('motion', $path)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }

    private function store(UploadedFile $file): string
    {
        $disk = Storage::disk('public');
        $path = DishMotion::UPLOADS.Str::random(40).'.mp4';
        $disk->makeDirectory(rtrim(DishMotion::UPLOADS, '/'));

        if ($this->convert($file->getRealPath(), $disk->path($path))) {
            return $path;
        }
        $disk->delete($path);

        if ($file->getMimeType() === 'video/mp4' && $file->getSize() <= self::LIGHT
            && $disk->putFileAs(dirname($path), $file, basename($path))) {
            return $path;
        }

        throw ValidationException::withMessages(['motion_file' => 'تعذر تجهيز هذا الملف على الخادم، ولم يتم حفظ التغييرات. '
            .'اختر حركة جاهزة من القائمة، أو ارفع مقطع MP4 لا يتجاوز 3 ميجابايت.']);
    }

    /** A silent square video: the sides are filled with the picture's own edge, clear parts with the menu's red. */
    private function convert(string $from, string $to): bool
    {
        $ffmpeg = (string) config('tish.ffmpeg', is_file('/usr/bin/ffmpeg') ? '/usr/bin/ffmpeg' : 'ffmpeg');
        try {
            $about = Process::timeout(15)->run([$ffmpeg, '-hide_banner', '-i', $from])->errorOutput();
            if (! preg_match('/Video:.*?[ ,](\d{2,5})x(\d{2,5})[ ,]/', $about, $size)) {
                return false;
            }
            [$width, $height] = [(int) $size[1], (int) $size[2]];
            if ($width * $height > 9_000_000) {
                return false;
            }
            $side = max($width, $height);
            [$left, $top] = [intdiv($side - $width, 2), intdiv($side - $height, 2)];
            [$right, $bottom] = [$side - $width - $left, $side - $height - $top];
            $filter = "color=c=0x9B0A10:s={$width}x{$height}:r=20[red];[0:v]fps=20,format=rgba[dish];"
                .'[red][dish]overlay=shortest=1:format=auto,format=yuv444p,'
                ."pad={$side}:{$side}:{$left}:{$top},fillborders=left={$left}:right={$right}:top={$top}:bottom={$bottom}:mode=smear,"
                .'scale='.self::CLOSER.':'.self::CLOSER.':flags=lanczos,crop='.self::SIZE.':'.self::SIZE.',format=yuv420p[out]';

            return Process::timeout(75)->run([
                $ffmpeg, '-v', 'error', '-nostdin', '-y', '-t', (string) self::SECONDS, '-i', $from,
                '-filter_complex', $filter, '-map', '[out]', '-an', '-c:v', 'libx264', '-preset', 'medium', '-crf', '29',
                '-threads', '2', '-movflags', '+faststart', $to,
            ])->successful() && is_file($to) && filesize($to) > 0;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
