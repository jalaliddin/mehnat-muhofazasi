<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use App\Support\DocumentKind;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CertificatePdf
{
    private const MONTHS = [
        1 => 'yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun',
        'iyul', 'avgust', 'sentabr', 'oktabr', 'noyabr', 'dekabr',
    ];

    /**
     * @param  iterable<Certificate>  $certificates
     */
    public function render(iterable $certificates): string
    {
        $certificates = is_array($certificates) ? $certificates : iterator_to_array($certificates, false);

        return Pdf::loadHTML($this->html($certificates))
            ->setPaper('a4', self::isGuvohnoma($certificates) ? 'landscape' : 'portrait')
            ->setOption('defaultFont', 'DejaVu Serif')
            ->output();
    }

    /**
     * Sertifikatlar HTML'i (PDF shu HTML'dan chiziladi; testlar matnni shu yerda tekshiradi).
     *
     * @param  iterable<Certificate>  $certificates
     */
    public function html(iterable $certificates): string
    {
        $certificates = is_array($certificates) ? $certificates : iterator_to_array($certificates, false);

        if (self::isGuvohnoma($certificates)) {
            return $this->guvohnomaHtml($certificates);
        }

        $pages = [];

        foreach ($certificates as $certificate) {
            $pages[] = [
                'number'       => $certificate->number,
                'qr'           => $this->qrDataUri(self::verifyUrl($certificate->public_code)),
                'data'         => $certificate->data ?? [],
            ];
        }

        return view('certificates.certificate', [
            'pages'  => $pages,
            'emblem' => 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('certificates/emblem.png'))),
        ])->render();
    }

    /** Birinchi hujjat turi butun chaqiruvning turini belgilaydi (guruh bitta turda). */
    private static function isGuvohnoma(array $certificates): bool
    {
        return ($certificates[0]->kind ?? null) === DocumentKind::GUVOHNOMA;
    }

    private function guvohnomaHtml(array $certificates): string
    {
        $pages = [];

        foreach ($certificates as $certificate) {
            $data = $certificate->data ?? [];
            $photo = $data['photo_path'] ?? null;

            $pages[] = [
                'number' => $certificate->number,
                'qr'     => $this->qrDataUri(self::verifyUrl($certificate->public_code)),
                'data'   => $data,
                'photo'  => $photo && Storage::disk('local')->exists($photo)
                    ? 'data:image/jpeg;base64,'.base64_encode(Storage::disk('local')->get($photo))
                    : null,
            ];
        }

        return view('certificates.guvohnoma', ['pages' => $pages])->render();
    }

    public static function gradeLabel(?string $grade): ?string
    {
        return [
            'excellent'      => "A'lo",
            'good'           => 'Yaxshi',
            'satisfactory'   => 'Qoniqarli',
            'unsatisfactory' => 'Qoniqarsiz',
        ][$grade] ?? null;
    }

    public static function verifyUrl(string $publicCode): string
    {
        return rtrim((string) config('app.url'), '/').'/sertifikat/'.$publicCode;
    }

    /**
     * @return array{year: string, day: string, month: string}|null
     */
    public static function dateParts(?string $ymd): ?array
    {
        if (! $ymd) {
            return null;
        }

        $date = Carbon::parse($ymd);

        return [
            'year'  => $date->format('Y'),
            'day'   => $date->format('d'),
            'month' => self::MONTHS[$date->month],
        ];
    }

    private function qrDataUri(string $url): string
    {
        $options = new QROptions([
            'outputType'    => QROutputInterface::GDIMAGE_PNG,
            'outputBase64'  => true,
            'scale'         => 6,
            'eccLevel'      => EccLevel::M,
            'addQuietzone'  => true,
            'quietzoneSize' => 1,
        ]);

        return (new QRCode($options))->render($url);
    }
}
