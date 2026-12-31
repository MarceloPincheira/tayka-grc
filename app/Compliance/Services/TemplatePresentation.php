<?php

namespace App\Compliance\Services;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\DocumentVersionRows;
use App\Identity\Models\CorporateGroup;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use LengthException;
use UnexpectedValueException;

/**
 * Una misma instantánea resuelta para vista previa, emisiones y Markdown portátil.
 *
 * @phpstan-import-type Layout from DocumentSections
 * @phpstan-import-type EditorNode from RichDocument
 * @phpstan-import-type ImageAttributes from RichDocument
 */
final readonly class TemplatePresentation
{
    public const VERSION_HEADERS = ['Versión', 'Elaboró', 'Aprobó', 'Fecha de aprobación', 'Clasificación de la información'];

    public const VERSION_WIDTHS = [13, 21, 21, 20, 25];

    /** @var Layout&array{header: string, footer: string, before: string, after: string, ...} */
    public array $layout;

    /** @var EditorNode */
    public array $body;

    /** @var ImageAttributes|null */
    public ?array $logo;

    public string $fingerprint;

    public string $title;

    public string $contentHashLabel;

    /** @var array{top: float, right: float, bottom: float, left: float} */
    public array $margins;

    public float $width;

    public float $height;

    /**
     * @param  list<array{number:int,author:string,approver:string,approved_on:string,classification:string,published:bool}>  $versionRows
     * @param  Layout  $layout
     * @param  EditorNode  $body
     * @param  array<string, string>  $fields
     */
    private function __construct(array $layout, array $body, array $fields, public array $versionRows, public string $contentHash, bool $lock = false)
    {
        $this->title = $fields['documento.titulo'];
        $this->contentHashLabel = 'Hash del contenido · Markdown original v'.$fields['documento.version'].' · SHA-256';
        unset($fields['pagina.actual'],$fields['pagina.total']);
        $fields = array_combine(array_map(fn ($key) => '{{'.$key.'}}', array_keys($fields)), $fields);
        foreach (['header', 'footer', 'before', 'after'] as $zone) {
            $layout[$zone] = strtr($layout[$zone] ?? '', $fields);
        }
        $size = 0;
        array_walk_recursive($body, static function (&$text, $key) use ($fields, &$size) {
            if ($key === 'text') {
                $text = strtr($text, $fields);
                $size += strlen($text);
                if ($size > VersionVault::MAX_TEXT_BYTES) {
                    throw new LengthException;
                }
            }
        });
        $this->layout = $layout;
        $this->body = $body;
        $this->logo = self::logo($layout, $lock);
        $this->fingerprint = hash('sha256', json_encode([
            $this->title, $this->layout, $this->body, $this->logo, self::VERSION_HEADERS, $this->versionCells(),
            $this->contentHashLabel, $this->contentHash,
        ], JSON_THROW_ON_ERROR));
        $this->margins = array_map(fn ($mm) => $mm * 72 / 25.4, $layout['margins']);
        [$w,$h] = $layout['paper'] === 'A4' ? [595.28, 841.89] : [612, 792];
        $landscape = $layout['orientation'] === 'landscape';
        $this->width = ($landscape ? $h : $w) - $this->margins['left'] - $this->margins['right'];
        $this->height = ($landscape ? $w : $h) - $this->margins['top'] - $this->margins['bottom'];
    }

    /**
     * @param  Layout  $layout
     * @param  EditorNode  $body
     */
    public static function sample(array $layout, array $body, string $name, string $kind): string
    {
        $sample = new self($layout, $body, [
            'grupo.nombre' => self::organizationName(),
            'documento.titulo' => $name, 'documento.codigo' => 'DOC-001', 'documento.version' => '1',
            'documento.aprobador' => 'Pendiente', 'documento.vigencia' => 'Por definir',
            'documento.historial' => 'Versión 1 · Borrador',
        ], [[
            'number' => 1, 'author' => 'Por asignar', 'approver' => 'Pendiente',
            'approved_on' => 'Pendiente', 'classification' => 'Sin clasificar', 'published' => false,
        ]], 'Pendiente de confirmar');

        return (new TemplatePdf($sample))->render();
    }

    public static function forVersion(object $version, bool $lock = false): ?self
    {
        $design = DocumentDesign::forVersion($version->id);
        if (! $design) {
            return null;
        }

        // Una franja vacía es una elección explícita, la ausencia de esa clave hereda el modelo.
        $layout = array_replace($design['template']['layout'], $design['page_sections'] ?? []);
        $before = self::displayBefore($version->sgsi_group_name ?? null, $layout, $design['editor_json']);
        if ($before !== null) {
            $layout['before'] = $before;
        }

        // La copia se comparte entre lectores que pueden tener permisos históricos distintos.
        return new self($layout, $design['editor_json'], self::fields($version), DocumentVersionRows::forVersion($version), $version->sha256, $lock);
    }

    /**
     * La línea adicional pertenece a la copia de lectura. El editor conserva las franjas originales.
     *
     * @param  Layout  $layout
     * @param  EditorNode  $body
     */
    public static function displayBefore(?string $group, array $layout, array $body): ?string
    {
        if ($group === null) {
            return null;
        }
        $literal = '/(?<![\pL\pN])'.preg_quote($group, '/').'(?![\pL\pN])/u';
        $identifies = static fn (string $text): bool => str_contains($text, '{{grupo.nombre}}') || preg_match($literal, $text) === 1;
        foreach (['header', 'footer', 'before', 'after'] as $zone) {
            if ($identifies($layout[$zone] ?? '')) {
                return null;
            }
        }
        $inBody = false;
        array_walk_recursive($body, static function ($text, $key) use ($identifies, &$inBody) {
            if (! $inBody && $key === 'text' && $identifies($text)) {
                $inBody = true;
            }
        });
        $before = $layout['before'] ?? '';

        return $inBody ? null : '{{grupo.nombre}}'.($before === '' ? '' : "\n".$before);
    }

    /** @return list<list<string>> */
    public function versionCells(): array
    {
        return array_map(static fn (array $row) => [
            (string) $row['number'], $row['author'], $row['approver'], $row['approved_on'], $row['classification'],
        ], $this->versionRows);
    }

    /**
     * @param  Layout  $layout
     * @return ImageAttributes|null
     */
    public static function logo(array $layout, bool $lock = false): ?array
    {
        $logo = $layout['logoPosition'] !== 'none' ? DocumentLogo::current($lock) : null;

        return $logo ? [
            'src' => 'data:image/png;base64,'.base64_encode($logo->png),
            'width' => $layout['logoWidth'], 'align' => $layout['logoAlign'], 'alt' => DocumentLogo::ALT,
        ] : null;
    }

    private static function organizationName(?string $stamp = null): string
    {
        return $stamp ?? CorporateGroup::current()['name'] ?? 'Organización';
    }

    /** @return array<string, string> */
    public static function fields(object $version): array
    {
        $version->current ??= DocumentPolicy::current()->where('v.id', $version->id)->exists();
        $version->superseded ??= DocumentPolicy::superseded($version);
        $approver = DocumentPolicy::wasApproved($version->status)
            ? DB::table('users')->where('id', $version->reviewer_id)->value('name') : null;
        $date = static fn (string $value) => (new DateTimeImmutable($value))->format('d/m/Y');

        // Solo publicaciones previas, sin notas de carga, comentarios ni borradores privados.
        $history = DB::table('document_versions')->where('document_id', $version->document_id)
            ->whereNotNull('published_at')->where('number', '<', $version->number)
            ->orderByDesc('number')->limit(5)->get(['number', 'published_at'])->reverse()
            ->map(fn ($v) => "v$v->number · ".$date($v->published_at))
            ->push("Versión $version->number · ".DocumentExport::label($version))->implode(' / ');

        return [
            'grupo.nombre' => self::organizationName($version->sgsi_group_name ?? null),
            'pagina.actual' => '1', 'pagina.total' => '1',
            'documento.titulo' => $version->title, 'documento.codigo' => "DOC-$version->document_id",
            'documento.version' => (string) $version->number,
            'documento.aprobador' => $approver ?? 'Pendiente de aprobación',
            'documento.vigencia' => DocumentExport::validityPeriod($version->valid_from, $version->valid_until),
            'documento.historial' => $history,
        ];
    }

    /** @return ImageAttributes|null */
    public function logoAt(string $zone): ?array
    {
        return $zone === $this->layout['logoPosition'] ? $this->logo : null;
    }

    public function logoPlacement(string $zone): string
    {
        if (! $this->logoAt($zone) || ! in_array($zone, ['header', 'footer'], true)) {
            return 'above';
        }

        return $this->layout['logoPlacement'] ?? 'above';
    }

    public function logoFollowsText(string $zone): bool
    {
        $placement = $this->logoPlacement($zone);

        return $placement === 'below' || ($placement === 'beside' && $this->layout['logoAlign'] === 'right');
    }

    /** Ancho en puntos de la columna de imagen, con separación para el texto adyacente. */
    public function logoColumn(string $zone): float
    {
        if ($this->logoPlacement($zone) !== 'beside' || $this->layout[$zone] === '') {
            return 0;
        }
        [, $width] = $this->image($this->logo, $this->logoHeight($zone));

        return ceil($width) + 12;
    }

    /** Reserva espacio para el texto en el margen y escala el logo sin deformarlo. */
    public function logoHeight(string $zone): float
    {
        $space = $this->margins[$zone === 'header' ? 'top' : 'bottom'];
        if ($this->logoPlacement($zone) === 'beside') {
            return min(33, $space - 16);
        }
        $text = strtr($this->layout[$zone], ['{{pagina.actual}}' => '999', '{{pagina.total}}' => '999']);
        $style = $this->layout[$zone.'Style'] ?? null;
        $size = $style['fontSize'] ?? 9;
        $lines = 0;
        if ($text !== '') {
            foreach (explode("\n", $text) as $line) {
                $lines += max(1, ceil(mb_strlen($line) * $size * 2 / 3 / $this->width));
            }
        }

        $reserve = $style && $lines > 0 ? 2 + ceil($size * 1.3 * $lines) : $lines * 13;

        return max(7, min(33, $space - 16 - $reserve));
    }

    public function markdown(): string
    {
        $blocks = [];
        foreach (['header', 'before', 'body', 'after', 'footer'] as $zone) {
            if ($zone === 'before') {
                $blocks[] = ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => [['type' => 'text', 'text' => $this->title]]];
                $blocks[] = $this->versionTable();
                // Markdown no combina columnas. La referencia identifica la versión bajo la tabla.
                $blocks[] = ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => $this->contentHashLabel],
                    ['type' => 'hardBreak'],
                    ['type' => 'text', 'text' => $this->contentHash],
                ]];
            }
            if ($zone === 'body') {
                array_push($blocks, ...($this->body['content'] ?? []));

                continue;
            }
            $logo = $this->logoAt($zone);
            $after = $this->logoFollowsText($zone);
            if ($logo && ! $after) {
                $blocks[] = ['type' => 'image', 'attrs' => $logo];
            }
            // Markdown no tiene páginas físicas. Conserva la leyenda sin inventar contadores.
            $text = preg_replace('/(?:p[áa]g(?:ina)?\.?\s*)?\{\{pagina\.(?:actual|total)\}\}(?:\s*(?:de|\/)\s*\{\{pagina\.total\}\})?/iu', '', $this->layout[$zone]);
            $text = preg_replace('/^\s*[·|]\s*|\s*[·|]\s*$/u', '', $text);
            foreach (explode("\n", trim($text)) as $line) {
                if ($line !== '') {
                    $blocks[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $line]]];
                }
            }
            if ($logo && $after) {
                $blocks[] = ['type' => 'image', 'attrs' => $logo];
            }
        }

        return RichMarkdown::render(['type' => 'doc', 'content' => $blocks], true);
    }

    /** @return EditorNode */
    private function versionTable(): array
    {
        $rows = [];
        foreach ([self::VERSION_HEADERS, ...$this->versionCells()] as $index => $values) {
            $cells = array_map(static fn (string $text) => [
                'type' => $index === 0 ? 'tableHeader' : 'tableCell',
                'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]],
            ], $values);
            $rows[] = ['type' => 'tableRow', 'content' => $cells];
        }

        return ['type' => 'table', 'content' => $rows];
    }

    /**
     * Los dos formatos de impresión trabajan en puntos. La referencia del editor es de 96 px/pulgada.
     *
     * @param  ImageAttributes  $attrs
     * @return array{string, float, float}
     */
    public function image(array $attrs, ?float $maxHeight = null): array
    {
        $source = $attrs['src'];
        $bytes = base64_decode(substr($source, 22), true);
        if (! str_starts_with($source, 'data:image/png;base64,') || ! $bytes || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw new UnexpectedValueException('Solo se pueden exportar imágenes PNG locales.');
        }
        [$width,$height] = getimagesizefromstring($bytes) ?: throw new UnexpectedValueException('Imagen dañada.');
        $scale = min($attrs['width'] * 0.75 / $width, $this->width / $width, ($maxHeight ?? $this->height - 20) / $height);

        return [$bytes, $width * $scale, $height * $scale];
    }

    public function render(string $format): string
    {
        return match ($format) {
            'docx' => (new TemplateWord($this))->render(),
            'pdf' => (new TemplatePdf($this))->render(),
            default => throw new UnexpectedValueException('Formato no admitido.'),
        };
    }
}
