<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Certificado de finalización · {{ $reference }}</title>
    <style>
        @page { margin: 24pt }
        body { margin: 0; color: #102f3c; font: 12pt/1.25 "DejaVu Sans"; text-align: center; overflow-wrap: break-word }
        main { height: 538pt; border: 1pt solid #a7c8c4; border-top: 6pt solid #08796b; padding: 0 44pt }
        header { margin-top: 35pt; font-size: 10pt; font-weight: bold; color: #08796b; letter-spacing: 3pt }
        h1 { margin: 7pt 0 0; font: 31pt "DejaVu Serif" }
        hr { width: 55pt; border: 0; border-top: 2pt solid #08796b; margin: 20pt auto }
        .company { font-size: 14pt; font-weight: bold }
        p { margin: 7pt 0; color: #486271 }
        .participant { font: bold 26pt/1.2 "DejaVu Serif"; color: #08796b; margin: 14pt 0 }
        .course { font-weight: bold; font-size: 18pt; margin-top: 13pt }
        .long { font-size: 14pt }
        .compact { font-size: 9.5pt; line-height: 1.04 }
        .brief header { margin-top: 48pt }
        .brief hr { margin: 29pt auto }
        .brief .participant { margin: 19pt 0 }
        .dense header { margin-top: 24pt }
        .dense hr { margin: 13pt auto }
        .dense .participant { margin: 7pt 0 }
        .dense .course { margin-top: 7pt }
        footer { position: absolute; left: 45pt; right: 45pt; bottom: 23pt; border-top: 1pt solid #a7c8c4; padding-top: 12pt }
        table { width: 100%; border-collapse: collapse }
        td { width: 50%; text-align: left; padding: 0; font-size: 13pt; font-weight: bold }
        td.reference { text-align: right }
        small { display: block; font-size: 10pt; font-weight: normal; margin-bottom: 3pt; color: #486271 }
        .digest { margin-top: 13pt; text-align: left; color: #486271; font-size: 9pt }
        code { font: 9.5pt "DejaVu Sans Mono"; margin-left: 8pt; color: #102f3c }
    </style>
</head>
<body>
@php($length = mb_strlen($company) + mb_strlen($participant) + mb_strlen($campaign))
<main @class(['brief' => $length <= 100, 'dense' => $length > 220])>
    <header>CAPACITACIÓN</header>
    <h1>Certificado de finalización</h1>
    <hr>
    <div @class(['company', 'compact' => mb_strlen($company) > 90])>{{ $company }}</div>
    <p>certifica que</p>
    <div @class(['participant', 'long' => mb_strlen($participant) > 45, 'compact' => mb_strlen($participant) > 110])>{{ $participant }}</div>
    <p>cumplió los requisitos de la capacitación</p>
    <div @class(['course', 'long' => mb_strlen($campaign) > 64, 'compact' => mb_strlen($campaign) > 110])>{{ $campaign }}</div>
    <footer>
        <table>
            <tr>
                <td><small>Fecha de aprobación</small>{{ $date->format('d/m/Y') }}</td>
                <td class="reference"><small>Referencia en Tayka GRC</small>{{ $reference }}</td>
            </tr>
        </table>
        <div class="digest">SHA-256 de los datos del certificado <code>{{ $content_sha256 }}</code></div>
    </footer>
</main>
</body>
</html>
