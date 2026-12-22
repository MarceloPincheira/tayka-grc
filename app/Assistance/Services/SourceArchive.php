<?php

namespace App\Assistance\Services;

use Illuminate\Validation\ValidationException;
use ZipArchive;

final class SourceArchive
{
    public static function unsafe(): never
    {
        throw ValidationException::withMessages(['files' => 'Revisa las rutas, entradas duplicadas y límites del archivo comprimido. No se permiten enlaces ni contenido activo.']);
    }

    public static function path(string $path): string
    {
        if (! mb_check_encoding($path, 'UTF-8') || strlen($path) > 500 || preg_match('~[\x00-\x1f:\\\\]|(?:^|/)(?:\.{0,2})(?:/|$)~', $path)) {
            self::unsafe();
        }

        return $path;
    }

    /** @return array<string,string> */
    public static function entries(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'sgsi');
        if (! $path) {
            self::unsafe();
        }
        try {
            file_put_contents($path, $bytes);
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::RDONLY) !== true || $zip->numFiles > 300 || ! $zip->numFiles) {
                self::unsafe();
            }
            $total = 0;
            $files = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! $stat || ! $zip->getExternalAttributesIndex($i, $os, $attrs)) {
                    self::unsafe();
                }
                $pathName = self::path(rtrim($stat['name'], '/'));
                $total += $stat['size'];
                if (! in_array(($attrs >> 16) & 0170000, [0, 0100000, 0040000], true) || $stat['encryption_method'] !== 0 ||
                   $total > 20000000 || $stat['size'] > 10000000 || $stat['size'] > max(4096, $stat['comp_size'] * 150) || isset($files[$pathName])) {
                    self::unsafe();
                }
                if (str_ends_with($stat['name'], '/')) {
                    continue;
                }
                $raw = $zip->getFromIndex($i, $stat['size'] + 1);
                if (! is_string($raw) || strlen($raw) !== $stat['size']) {
                    self::unsafe();
                }
                $files[$pathName] = $raw;
            }
            $zip->close();

            return $files;
        } finally {
            unlink($path);
        }
    }

    public static function detect(string $bytes): string
    {
        if (str_starts_with($bytes, "PK\x03\x04")) {
            $entries = self::entries($bytes);
            foreach ($entries as $path => $xml) {
                if (str_ends_with(strtolower($path), 'vbaproject.bin') || preg_match('~\.(xml|rels)$~i', $path) && preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
                    self::unsafe();
                }
            }

            return match (true) {
                isset($entries['xl/workbook.xml']) => 'xlsx',
                isset($entries['word/document.xml']) => 'docx',
                default => 'zip',
            };
        }
        if (str_starts_with($bytes, '%PDF-')) {
            return 'pdf';
        }

        return match ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes)) {
            'image/jpeg','image/png' => 'image',
            'text/plain','text/markdown','text/csv' => mb_check_encoding($bytes, 'UTF-8') ? 'text' : 'unknown',
            default => 'unknown',
        };
    }
}
