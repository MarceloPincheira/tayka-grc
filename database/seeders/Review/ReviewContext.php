<?php

namespace Database\Seeders\Review;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ReviewContext
{
    public int $author;

    public int $reviewer;

    public int $staff;

    public int $person;

    public int $area;

    public int $osi;

    public int $cto;

    public int $cfo;

    public int $ceo;

    public int $contract;

    public int $duty;

    public int $version;

    public int $finding;

    public int $risk;

    public int $action;

    /** @var list<int> */
    public array $companies = [];

    /** @var list<int> */
    public array $assets = [];

    /** @var list<int> */
    public array $services = [];

    /** @var list<int> */
    public array $controls = [];

    /** @var list<string> */
    private array $files = [];

    public function __construct(public readonly int $viewer) {}

    public function store(string $key, string $encryptedBytes): void
    {
        $disk = Storage::disk('private');
        if ($disk->exists($key)) {
            throw new RuntimeException('Ya existe el archivo de revisión. Se canceló la carga.');
        }
        $this->files[] = $key;
        if (! $disk->put($key, $encryptedBytes)) {
            throw new RuntimeException('No se pudo guardar el archivo de revisión.');
        }
    }

    public function discardFiles(): void
    {
        if ($this->files !== []) {
            Storage::disk('private')->delete($this->files);
        }
    }
}
