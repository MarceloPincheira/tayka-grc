<?php

namespace App\Compliance\Services;

use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class ExtractDocumentText
{
    public const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public const PDF = 'application/pdf';

    /** @return array{string,string} */
    public function extract(string $mime, string $bytes): array
    {
        if ($mime === self::DOCX) {
            $markdown = $this->convert([
                '/usr/bin/pandoc', '--sandbox', '--from=docx', '--to=gfm-raw_html', '--wrap=none', '--strip-comments',
                '--lua-filter='.resource_path('pandoc/transcription.lua'), '+RTS', '-M192M', '-RTS',
            ], $bytes);
            $notice = 'Coteja tablas, encabezados, imágenes y notas con el Word original. Se omiten los destinos de los enlaces.';
        } elseif ($mime === self::PDF) {
            $text = $this->convert(['/usr/bin/pdftotext', '-enc', 'UTF-8', '-layout', '-', '-'], $bytes);
            [$markdown,$notice] = $this->pages($text);
        } else {
            throw ValidationException::withMessages(['file' => 'Se requiere un archivo Word DOCX o PDF.']);
        }
        VersionVault::validateMarkdown($markdown);

        return [$markdown, $notice];
    }

    /** @param list<string> $arguments */
    private function convert(array $arguments, string $bytes): string
    {
        // Entrada y salida por tubería. Sin nombres de archivo del cliente ni variables de la aplicación.
        $process = new Process(['/usr/bin/env', '-i', 'LANG=C.UTF-8', '/usr/bin/prlimit', '--as=536870912', '--cpu=8', '--core=0', '--', ...$arguments], '/tmp', null, $bytes, 12);
        $output = '';
        $diagnostics = 0;
        try {
            $process->start();
            foreach ($process as $type => $chunk) {
                if ($type === Process::OUT) {
                    $output .= $chunk;
                } else {
                    $diagnostics += strlen($chunk);
                }
                if (strlen($output) > VersionVault::MAX_TEXT_BYTES || $diagnostics > 65536) {
                    throw ValidationException::withMessages(['file' => 'El documento supera los límites de extracción. Divide el archivo o transcribe por secciones.']);
                }
            }
        } catch (ProcessTimedOutException) {
            throw ValidationException::withMessages(['file' => 'El documento tardó demasiado en procesarse. Revisa el archivo original.']);
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
        if (! $process->isSuccessful()) {
            throw ValidationException::withMessages(['file' => 'No se pudo extraer el texto. Comprueba el formato, la protección del archivo y el conversor local.']);
        }
        if (! preg_match('/[\p{L}\p{N}]/u', $output)) {
            throw ValidationException::withMessages(['file' => 'Sin texto extraíble. Puede requerir reconocimiento óptico de caracteres (OCR).']);
        }

        return $output;
    }

    /** @return array{string,string} */
    private function pages(string $text): array
    {
        $markdown = '';
        $blank = 0;
        // Poppler termina cada página con un salto, incluso la última.
        $pages = explode("\f", str_ends_with($text, "\f") ? substr($text, 0, -1) : $text);
        if (count($pages) > 1000) {
            throw ValidationException::withMessages(['file' => 'El PDF supera las 1000 páginas. Divide el archivo para cotejarlo.']);
        }
        foreach ($pages as $index => $page) {
            $markdown .= '## Página '.($index + 1)."\n\n";
            if (trim($page) === '') {
                $blank++;
                $markdown .= "*Sin texto extraíble. Revisar el original.*\n\n";

                continue;
            }
            // Conservar las columnas como texto literal, sin interpretar el contenido del PDF como sintaxis.
            $markdown .= '    '.str_replace("\n", "\n    ", rtrim($page))."\n\n";
        }
        $notice = 'Coteja la distribución, las tablas y las imágenes con el PDF original. La extracción no incluye OCR.';
        if ($blank) {
            $notice = "Extracción parcial. Páginas sin texto extraíble: $blank. ".$notice;
        }

        return [$markdown, $notice];
    }
}
