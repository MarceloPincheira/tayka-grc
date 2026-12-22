<?php

namespace App\Assistance\Services;

use ZipArchive;

final class ConnectorBundle
{
    private const PACKAGES = [
        'code' => ['name' => 'tayka-grc.zip', 'files' => ['install.mjs', 'skills/tayka-grc/SKILL.md']],
        'desktop' => ['name' => 'tayka-grc.mcpb', 'files' => ['manifest.json']],
        'chatgpt' => ['name' => 'tayka-grc-chatgpt.zip', 'files' => ['chatgpt.mjs']],
        'codex' => ['name' => 'tayka-grc-codex.zip', 'files' => ['codex.mjs']],
    ];

    /** @return list<string> */
    public static function clients(): array
    {
        return array_keys(self::PACKAGES);
    }

    public function filename(string $client): string
    {
        abort_unless(isset(self::PACKAGES[$client]), 404);

        return self::PACKAGES[$client]['name'];
    }

    public function create(string $client): string
    {
        abort_unless(isset(self::PACKAGES[$client]), 404);
        $files = self::PACKAGES[$client]['files'];
        $path = tempnam(sys_get_temp_dir(), 'tayka');
        abort_if($path === false, 500);
        try {
            $zip = new ZipArchive;
            abort_unless($zip->open($path, ZipArchive::OVERWRITE) === true, 500);
            foreach ([...$files, 'server.mjs', 'client.mjs'] as $name) {
                abort_unless($zip->addFile(base_path("connector/$name"), $name), 500);
                $zip->setMtimeName($name, 1704067200);
            }
            abort_unless($zip->close(), 500);

            return file_get_contents($path);
        } finally {
            unlink($path);
        }
    }
}
