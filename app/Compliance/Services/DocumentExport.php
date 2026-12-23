<?php

namespace App\Compliance\Services;

use DateTimeImmutable;
use Generator;
use InvalidArgumentException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Extension\Strikethrough\Strikethrough;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\MarkdownParser;
use LengthException;

final readonly class DocumentExport
{
    public string $title;

    public ?string $groupName;

    public string $identity;

    public string $dates;

    public Node $body;

    public bool $landscape;

    public static function label(object $version): string
    {
        return $version->current ? 'Vigente' : match (($version->superseded ?? false) ? 'superseded' : $version->status) {
            'superseded' => 'Sustituida',
            'draft' => 'Borrador',
            'review' => 'En revisión',
            'observed' => 'Con observaciones',
            'approved' => 'Aprobada sin publicar',
            'obsolete' => 'Obsoleta',
            'published' => 'Publicada sin vigencia actual',
            default => 'Sin vigencia actual',
        };
    }

    public static function validityPeriod(string $from, ?string $until): string
    {
        $start = (new DateTimeImmutable($from))->format('d/m/Y');

        return $until === null
            ? $start.' · Sin vencimiento'
            : $start.' al '.(new DateTimeImmutable($until))->format('d/m/Y');
    }

    private function __construct(object $version, string $markdown)
    {
        $kind = match ($version->kind) {
            'policy' => 'Política',
            'annex' => 'Anexo',
            'procedure' => 'Procedimiento',
            default => throw new InvalidArgumentException('Tipo de documento no admitido.'),
        };
        $status = self::label($version);
        $this->title = $version->title;
        $this->groupName = $version->sgsi_group_name ?? null;
        $this->identity = "$kind $version->document_id     /     Versión $version->number     /     $status";
        $prefix = $version->valid_until === null ? 'Vigente desde el ' : 'Período de vigencia del ';
        $this->dates = $prefix.self::validityPeriod($version->valid_from, $version->valid_until);

        // Acota el trabajo antes del análisis y antes de maquetar en el proceso web.
        if (strlen($markdown) > 256 * 1024 || substr_count($markdown, "\n") > 5000) {
            throw new LengthException;
        }
        $environment = new Environment([
            'max_nesting_level' => 20, 'max_delimiters_per_line' => 1000,
            'table' => ['max_autocompleted_cells' => 1000],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $environment->addExtension(new StrikethroughExtension);
        $this->body = (new MarkdownParser($environment))->parse($markdown);
        $count = $cells = 0;
        $landscape = false;
        foreach ($this->body->iterator() as $node) {
            if (++$count > 6000 || $node->getDepth() > 32) {
                throw new LengthException;
            }
            if ($node instanceof TableCell && ++$cells > 1000) {
                throw new LengthException;
            }
            if ($node instanceof Table && count(self::widths($node)) >= 7) {
                $landscape = true;
            }
        }
        $this->landscape = $landscape;
    }

    public static function render(object $version, string $markdown, string $format, ?DocumentLogo $logo = null): string
    {
        $document = new self($version, $markdown);

        return match ($format) {
            'docx' => (new WordDocument)->render($document, $logo),
            'pdf' => (new PdfDocument)->render($document),
            default => throw new InvalidArgumentException('Formato de exportación no admitido.'),
        };
    }

    /**
     * Solo texto y formato local. De enlaces e imágenes se conserva la etiqueta, nunca el destino.
     *
     * @param  array<string, scalar>  $style
     * @return Generator<int, array{string, array<string, scalar>}>
     */
    public static function spans(Node $node, array $style = []): Generator
    {
        if ($node instanceof Newline) {
            yield ["\n", $style];
        } elseif ($node instanceof StringContainerInterface) {
            yield [$node->getLiteral(), $node instanceof Code ? ['name' => 'Courier New'] + $style : $style];
        } else {
            $style = match (true) {
                $node instanceof Strong => ['bold' => true] + $style,
                $node instanceof Emphasis => ['italic' => true] + $style,
                $node instanceof Strikethrough => ['strikethrough' => true] + $style,
                default => $style,
            };
            foreach ($node->children() as $child) {
                yield from self::spans($child, $style);
            }
        }
    }

    /**
     * El ancho mínimo protege las columnas cortas y la raíz cuadrada modera los textos largos.
     *
     * @return list<float>
     */
    public static function widths(Table $table): array
    {
        $weights = [];
        foreach ($table->children() as $section) {
            foreach ($section->children() as $row) {
                $column = 0;
                foreach ($row->children() as $cell) {
                    $length = 0;
                    foreach (self::spans($cell) as [$text]) {
                        $length += mb_strlen($text);
                    }
                    $weights[$column] = max($weights[$column] ?? 4, sqrt(min(100, $length)));
                    if (++$column > 12) {
                        throw new LengthException;
                    }
                }
            }
        }
        $total = array_sum($weights);

        return array_map(static fn ($weight) => 0.4 / count($weights) + 0.6 * $weight / $total, $weights);
    }
}
