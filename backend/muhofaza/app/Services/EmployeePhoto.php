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
    // Burishdan oldin uzun tomon shunga kichraytiriladi: imagerotate rasmning ikkinchi nusxasini yaratadi.
    private const MAX_SIDE = 2000;

    public function __construct(private CertificateService $certificates)
    {
    }

    /** @return ?string guvohnomani yangilab bo'lmaganligi haqida ogohlantirish */
    public function store(Employee $employee, UploadedFile $file): ?string
    {
        $contents = $this->render($file);
        $path = "employees/photos/{$employee->id}-".Str::random(8).'.jpg';
        $old = $employee->photo_path;

        Storage::disk('local')->put($path, $contents);
        $employee->update(['photo_path' => $path]);

        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        return $this->certificates->refreshForEmployee($employee);
    }

    public function delete(Employee $employee): ?string
    {
        $old = $employee->photo_path;

        if ($old) {
            $employee->update(['photo_path' => null]);
            Storage::disk('local')->delete($old);
        }

        return $this->certificates->refreshForEmployee($employee);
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

        $source = $this->orient($this->downscale($source), $file);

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

    /** Uzun tomoni MAX_SIDE dan katta rasmni nisbatini saqlab kichraytiradi (shaffof joylar oq bo'ladi). */
    private function downscale(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = self::MAX_SIDE / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $small = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255));
        imagecopyresampled($small, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $small;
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
