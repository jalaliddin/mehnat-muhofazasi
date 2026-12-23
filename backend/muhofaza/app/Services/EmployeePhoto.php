<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * O'quvchi rasmi: markazdan 3:4 kesiladi, 600x800 JPEG qilib yopiq (local) diskda saqlanadi.
 * Rasm o'zgarsa xodimning imzolanmagan guvohnomalari yangilanadi.
 */
class EmployeePhoto
{
    private const WIDTH = 600;
    private const HEIGHT = 800;
    private const QUALITY = 85;
    private const MAX_PIXELS = 50_000_000;

    public function __construct(private CertificateService $certificates)
    {
    }

    public function store(Employee $employee, UploadedFile $file): void
    {
        $contents = $this->render($file);
        $path = "employees/photos/{$employee->id}-".Str::random(8).'.jpg';
        $old = $employee->photo_path;

        Storage::disk('local')->put($path, $contents);
        $employee->update(['photo_path' => $path]);

        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        $this->certificates->refreshForEmployee($employee);
    }

    public function delete(Employee $employee): void
    {
        $old = $employee->photo_path;

        if ($old) {
            $employee->update(['photo_path' => null]);
            Storage::disk('local')->delete($old);
        }

        $this->certificates->refreshForEmployee($employee);
    }

    private function render(UploadedFile $file): string
    {
        // Dekodlashdan oldin sarlavhadagi o'lchamni tekshiramiz: GD katta rasmni xotirada to'liq ochadi.
        $size = @getimagesize($file->getRealPath());

        if ($size && $size[0] * $size[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['photo' => ["Rasm o'lchami juda katta (50 megapikseldan oshmasin)"]]);
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $source) {
            throw ValidationException::withMessages(['photo' => ["Rasmni o'qib bo'lmadi"]]);
        }

        $source = $this->orient($source, $file);

        $width = imagesx($source);
        $height = imagesy($source);

        // Markazdan 3:4 kesish
        if ($width * self::HEIGHT > $height * self::WIDTH) {
            $cropHeight = $height;
            $cropWidth = (int) round($height * self::WIDTH / self::HEIGHT);
        } else {
            $cropWidth = $width;
            $cropHeight = (int) round($width * self::HEIGHT / self::WIDTH);
        }
        $srcX = intdiv($width - $cropWidth, 2);
        $srcY = intdiv($height - $cropHeight, 2);

        // Oq fonli kanvas: shaffof PNG qora bo'lib qolmasin
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, self::WIDTH, self::HEIGHT, $cropWidth, $cropHeight);
        unset($source);

        ob_start();
        imagejpeg($canvas, null, self::QUALITY);

        return (string) ob_get_clean();
    }

    /** Telefon rasmining EXIF burilishini tuzatadi (exif kengaytmasi bo'lmasa o'tkazib yuboriladi). */
    private function orient(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}
