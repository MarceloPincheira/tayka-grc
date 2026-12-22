<?php

namespace App\Review\Services;

use App\Compliance\Services\ExtractDocumentText;
use App\Compliance\Services\VersionVault;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use ZipArchive;

final class StructuredText
{
    /** @return array{text:string,images:array<int,string>,notice:string} */
    public static function extract(string $format, string $bytes): array
    {
        $images = [];
        $partial = false;
        $text = '';
        if ($format === 'pdf') {
            try {
                [$text] = (new ExtractDocumentText)->extract(ExtractDocumentText::PDF, $bytes);
            } catch (ValidationException) {
                $text = "## Página 1\nSin texto recuperable. Cotejar el original completo.";
                $partial = true;
            }
            $text = preg_replace_callback('/^## Página (\d+)/m', function ($m) use (&$images, &$partial, $bytes) {
                $page = $m[1];
                $png = (int) $page <= 8 ? self::convert(['/usr/bin/pdftoppm', '-f', $page, '-l', $page, '-scale-to', '1100', '-singlefile', '-png', '-'], $bytes, 1048576) : null;
                if (! $png || ! str_starts_with($png, "\x89PNG")) {
                    $partial = true;

                    return $m[0]."\n[Imagen pendiente de cotejo]";
                }
                $images[] = 'data:image/png;base64,'.base64_encode($png);

                return $m[0]."\n[Imagen ".count($images).']';
            }, $text) ?? '';
        } elseif ($format === 'docx') {
            $raw = self::convert(['/usr/bin/pandoc', '--sandbox', '--from=docx', '--to=gfm-raw_html', '--wrap=none', '--strip-comments', '--lua-filter='.resource_path('pandoc/review.lua'), '+RTS', '-M192M', '-RTS'], $bytes, VersionVault::MAX_TEXT_BYTES);
            if ($raw) {
                $tmp = tmpfile();
                abort_if(! $tmp, 503);
                fwrite($tmp, $bytes);
                $archive = new ZipArchive;
                $open = $archive->open(stream_get_meta_data($tmp)['uri'], ZipArchive::RDONLY) === true;
                try {
                    $text = preg_replace_callback('/TAYKAIMAGEBEGIN([a-zA-Z0-9_.-]+?)TAYKAIMAGEEND/', function ($m) use ($archive, $open, &$images, &$partial) {
                        $file = 'word/media/'.$m[1];
                        $stat = $open ? $archive->statName($file) : false;
                        $image = $stat && $stat['size'] <= 1048576 && count($images) < 12 ? $archive->getFromName($file, 1048576) : false;
                        $info = $image ? @getimagesizefromstring($image) : false;
                        if (! $info || $info[0] * $info[1] > 8000000 || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                            $partial = true;

                            return '[Imagen pendiente de cotejo]';
                        }
                        $images[] = 'data:'.$info['mime'].';base64,'.base64_encode($image);

                        return '[Imagen '.count($images).']';
                    }, $raw) ?? '';
                } finally {
                    if ($open) {
                        $archive->close();
                    }
                    fclose($tmp);
                }
            }
        } else {
            abort(422);
        }
        if (trim($text) === '') {
            $partial = true;
            $text = 'Documento completo pendiente de cotejo manual.';
        }
        $notice = ($partial ? 'Extracción parcial. ' : '').'Coteja la numeración, las tablas y las imágenes con el original antes de usar el texto.';

        return compact('text', 'images', 'notice');
    }

    /** @param list<string> $command */
    private static function convert(array $command, string $bytes, int $limit): ?string
    {
        $process = new Process(['/usr/bin/env', '-i', 'LANG=C.UTF-8', '/usr/bin/prlimit', '--as=536870912', '--cpu=6', '--core=0', '--', ...$command], '/tmp', null, $bytes, 9);
        $output = '';
        try {
            $process->start();
            foreach ($process as $type => $chunk) {
                if ($type === Process::OUT) {
                    $output .= $chunk;
                }
                if (strlen($output) > $limit) {
                    return null;
                }
            }

            return $process->isSuccessful() ? $output : null;
        } catch (ProcessTimedOutException) {
            return null;
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
    }
}
