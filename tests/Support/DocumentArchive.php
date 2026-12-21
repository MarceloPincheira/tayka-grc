<?php

namespace Tests\Support;

use PHPUnit\Framework\Assert;
use ZipArchive;

final class DocumentArchive
{
    /** @return array<string, string> */
    public static function entries(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'documento-');
        Assert::assertIsString($path);
        $zip = new ZipArchive;
        try {
            Assert::assertSame(strlen($bytes), file_put_contents($path, $bytes));
            Assert::assertTrue($zip->open($path, ZipArchive::RDONLY));
            $entries = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                $contents = $zip->getFromIndex($index);
                Assert::assertIsString($name);
                Assert::assertIsString($contents);
                $entries[$name] = $contents;
            }

            return $entries;
        } finally {
            if ($zip->filename !== '') {
                $zip->close();
            }
            unlink($path);
        }
    }
}
