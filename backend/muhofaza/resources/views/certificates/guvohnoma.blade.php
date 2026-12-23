<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 0; }
    * { font-family: 'DejaVu Serif', serif; }
    body { margin: 0; color: #111; font-size: 10pt; line-height: 1.4; }

    .sheet { position: relative; width: 297mm; height: 208mm; page-break-after: always; }
    .sheet.last { page-break-after: auto; }

    .half { position: absolute; top: 0; width: 148.5mm; height: 208mm; }
    .half.left { left: 0; }
    .half.right { left: 148.5mm; }
    .fold { position: absolute; top: 0; left: 148.2mm; width: 0.3mm; height: 208mm; border-left: 0.8pt dashed #777; }

    .frame-outer { position: absolute; top: 7mm; left: 7mm; width: 132.5mm; height: 192mm; border: 1.8pt solid #1F5E63; }
    .frame-inner { position: absolute; top: 8.4mm; left: 8.4mm; width: 129.7mm; height: 189.2mm; border: 0.6pt solid #1F5E63; }
    .content { position: absolute; top: 14mm; left: 14mm; width: 120.5mm; height: 180mm; }

    .center { text-align: center; }
    .institution { text-align: center; font-weight: bold; padding-top: 2mm; }
    .title { text-align: center; font-weight: bold; font-size: 22pt; margin-top: 9mm; letter-spacing: 0.5pt; }
    .line { margin-top: 6mm; }
    .u { font-weight: bold; text-decoration: underline; }
    .block { margin-top: 3mm; }

    .bottom-row { position: absolute; left: 0; top: 140mm; width: 120.5mm; height: 40mm; }
    .qr { position: absolute; left: 0; top: 13mm; width: 27mm; height: 27mm; }
    .photo { position: absolute; left: 90.5mm; top: 0; width: 30mm; height: 40mm; border: 0.6pt solid #888; text-align: center; background: #f2f2f2; }
    .photo img { width: 30mm; height: 40mm; }
    .photo span { position: absolute; left: 0; right: 0; top: 16mm; color: #bbb; font-size: 13pt; }

    .sign-table { position: absolute; left: 0; top: 130mm; width: 120.5mm; border-collapse: collapse; }
    .sign-table td { height: 9mm; vertical-align: bottom; padding: 0; font-size: 10pt; }
    .sign-table td.l { width: 62%; }
    .sign-table td.r { border-bottom: 0.8pt solid #111; }
    .issued { position: absolute; left: 0; top: 170mm; }
</style>
</head>
<body>
@foreach ($pages as $page)
    @php
        $d = $page['data'];
        $blank = '______________';
        $value = fn (string $key, string $empty = '______________') => filled($d[$key] ?? null) ? $d[$key] : $empty;
        $upper = fn (string $key) => filled($d[$key] ?? null) ? mb_strtoupper($d[$key]) : '______________';
        $date = fn (?string $ymd, string $empty = '__.__.____') => filled($ymd) ? \Illuminate\Support\Carbon::parse($ymd)->format('d.m.Y') : $empty;
        $grade = fn (string $key) => \App\Services\CertificatePdf::gradeLabel($d[$key] ?? null) ?? '________';
        $hours = fn (string $key) => filled($d[$key] ?? null) ? $d[$key].' soat' : '____ soat';
        // Uzun matnlar kadrdan chiqib ketmasligi uchun shrift o'lchami uzunlikka qarab kichrayadi.
        $fit = function (?string $text, float $base, array $steps): string {
            $length = mb_strlen((string) $text);
            foreach ($steps as $limit => $size) {
                if ($length > $limit) {
                    $base = $size;
                }
            }
            return "font-size: {$base}pt";
        };
        $institution = $value('institution_name');
        $profession = $upper('profession');
        $rank = filled($d['qualification_rank'] ?? null) ? $d['qualification_rank'].'-razryad' : '______-razryad';
    @endphp
    <div class="sheet {{ $loop->last ? 'last' : '' }}">
        <div class="half left">
            <div class="frame-outer"></div>
            <div class="frame-inner"></div>
            <div class="content">
                <div class="institution" style="{{ $fit($d['institution_name'] ?? '', 9, [40 => 8, 80 => 7, 120 => 6]) }}">{{ filled($d['institution_name'] ?? null) ? $d['institution_name'] : ' ' }}</div>
                <div class="title">GUVOHNOMA № {{ $page['number'] ?: '_______' }}</div>

                <div class="line">Ushbu guvohnoma</div>
                <div class="block center"><span class="u" style="{{ $fit($d['full_name'] ?? '', 11.5, [28 => 10, 40 => 8.5, 65 => 7, 100 => 5.5]) }}">{{ $upper('full_name') }}</span></div>
                <div class="block" style="{{ $fit($d['institution_name'] ?? '', 10, [50 => 9, 90 => 8, 130 => 7]) }}">ga shu haqida berildiki, u {{ $date($d['course_start_date'] ?? null) }} dan {{ $date($d['course_end_date'] ?? null) }} gacha {{ $institution }}da</div>
                <div class="block center"><span class="u" style="{{ $fit($d['profession'] ?? '', 11, [22 => 9.5, 38 => 8.5, 58 => 7.5, 90 => 6]) }}">{{ $profession }}</span></div>
                <div class="block">kasbi bo'yicha o'qishni tamomladi.</div>

                <div class="bottom-row">
                    <img class="qr" src="{{ $page['qr'] }}" alt="">
                    <div class="photo">
                        @if ($page['photo'])
                            <img src="{{ $page['photo'] }}" alt="">
                        @else
                            <span>3×4</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="fold"></div>

        <div class="half right">
            <div class="frame-outer"></div>
            <div class="frame-inner"></div>
            <div class="content">
                <div class="line" style="margin-top: 2mm">Imtihon komissiyasining {{ $date($d['protocol_date'] ?? null) }} dagi № {{ $value('protocol_number', '_______') }} bayonnomasi qaroriga ko'ra:</div>
                <div class="block" style="margin-top: 5mm">Nazariy ta'lim — {{ $hours('theory_hours') }}, baho: <b>{{ $grade('theory_grade') }}</b></div>
                <div style="margin-top: 1mm">Amaliy ta'lim — {{ $hours('practical_hours') }}, baho: <b>{{ $grade('practical_grade') }}</b></div>
                <div class="block" style="margin-top: 5mm">malaka berildi: <span class="u" style="{{ $fit($d['profession'] ?? '', 10, [18 => 9, 30 => 8, 50 => 7, 80 => 5.5]) }}">{{ $profession }} {{ $rank }}</span></div>

                <table class="sign-table">
                    <tr><td class="l">Komissiya raisi</td><td class="r"></td></tr>
                    <tr><td class="l">Ta'lim muassasasi rahbari</td><td class="r"></td></tr>
                    <tr><td class="l">Davlat texnik inspektori</td><td class="r"></td></tr>
                </table>
                <div class="issued">Berilgan sana: {{ $date($d['issue_date'] ?? null, '___________') }} y.</div>
            </div>
        </div>
    </div>
@endforeach
</body>
</html>
