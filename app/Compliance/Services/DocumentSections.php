<?php

namespace App\Compliance\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * Las plantillas comparten validación con las copias. Solo el modelo puede definir las zonas protegidas.
 *
 * @phpstan-type SectionStyle array{align: string, fontFamily: string, fontSize: int, color: string, bold: bool, italic: bool}
 * @phpstan-type PageSections array{
 *     header?: string, footer?: string, headerStyle?: SectionStyle, footerStyle?: SectionStyle,
 *     logoPosition?: string, logoAlign?: string, logoWidth?: int, logoPlacement?: string
 * }
 * @phpstan-type Layout array{
 *     paper: string, orientation: string, fontFamily: string, fontSize: int|numeric-string, color: string,
 *     margins: array{top: int|numeric-string, right: int|numeric-string, bottom: int|numeric-string, left: int|numeric-string},
 *     header?: string, footer?: string, before?: string, after?: string, headerStyle?: SectionStyle, footerStyle?: SectionStyle,
 *     logoPosition: string, logoAlign: string, logoWidth: int, logoPlacement?: string
 * }
 */
final class DocumentSections
{
    private const EDITABLE = ['header', 'footer', 'headerStyle', 'footerStyle'];

    private const LOGO = ['logoPosition', 'logoAlign', 'logoWidth', 'logoPlacement'];

    private const FIELDS = [
        '{{grupo.nombre}}', '{{documento.codigo}}', '{{documento.titulo}}', '{{documento.version}}',
        '{{documento.aprobador}}', '{{documento.vigencia}}', '{{documento.historial}}',
    ];

    /**
     * @param  array<string, mixed>  $layout
     * @return Layout
     */
    public static function template(array $layout): array
    {
        self::validateLogo($layout, 'layout.logoPlacement');
        foreach (['header', 'footer', 'before', 'after'] as $field) {
            // El middleware convierte las cadenas vacías de las solicitudes JSON en null.
            $layout[$field] ??= '';
        }
        foreach ([...self::EDITABLE, 'before', 'after'] as $field) {
            if (array_key_exists($field, $layout)) {
                self::validate($field, $layout[$field], "layout.$field");
            }
        }

        return $layout;
    }

    /**
     * @param  Layout  $layout
     * @return PageSections
     */
    public static function differences(string $json, array $layout): array
    {
        try {
            $sections = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $sections = null;
        }
        if (! is_array($sections) || ! str_starts_with(ltrim($json), '{') || array_diff(array_keys($sections), self::EDITABLE, self::LOGO)) {
            throw ValidationException::withMessages(['page_sections' => 'Solo puedes personalizar el encabezado, el pie y la ubicación del logo.']);
        }
        $layout += ['logoPlacement' => 'above'];
        if (array_intersect(array_keys($sections), self::LOGO)) {
            if ($layout['logoPosition'] === 'none' || ($sections['logoPosition'] ?? null) === 'none') {
                throw ValidationException::withMessages(['page_sections' => 'La plantilla determina si el documento incluye el logo.']);
            }
            self::validateLogo(array_replace($layout, $sections), 'page_sections');
        }
        foreach ($sections as $field => $value) {
            if (in_array($field, self::EDITABLE, true)) {
                self::validate($field, $value, 'page_sections');
            }
            $original = $layout[$field] ?? null;
            // El orden de los atributos de un estilo JSON no cambia su significado.
            if (is_array($value) ? $value == $original : $value === $original) {
                unset($sections[$field]);
            }
        }

        return $sections;
    }

    /** @param array<string, mixed> $layout */
    private static function validateLogo(array $layout, string $error): void
    {
        $layout += ['logoPlacement' => 'above'];
        $position = $layout['logoPosition'] ?? null;
        $align = $layout['logoAlign'] ?? null;
        $width = $layout['logoWidth'] ?? null;
        $placement = $layout['logoPlacement'];
        $edge = in_array($position, ['header', 'footer'], true);
        if ((! $edge && ! in_array($position, ['none', 'before', 'after'], true))
            || ! in_array($align, ['left', 'center', 'right'], true)
            || ! is_int($width) || $width < 40 || $width > 320
            || ! in_array($placement, $edge ? ['above', 'below', 'beside'] : ['above'], true)
            || ($placement === 'beside' && $align === 'center')) {
            throw ValidationException::withMessages([$error => 'Elige un ancho de 40 a 320 px y una posición compatible. Junto al texto usa la izquierda o la derecha del encabezado o del pie.']);
        }
    }

    private static function validate(string $field, mixed $value, string $error): void
    {
        if (str_ends_with($field, 'Style')) {
            $validator = Validator::make(['style' => $value], [
                'style' => 'required|array:align,fontFamily,fontSize,color,bold,italic',
                'style.align' => 'required|string|in:left,center,right',
                'style.fontFamily' => 'required|string|in:Arial,Times New Roman,Courier New',
                'style.fontSize' => 'required|integer:strict|between:8,14',
                'style.color' => ['required', 'string', 'regex:/^#[a-f0-9]{6}\\z/i'],
                'style.bold' => 'required|boolean:strict',
                'style.italic' => 'required|boolean:strict',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages([$error => 'Revisa la fuente, el tamaño de 8 a 14 puntos, el color, la alineación y el estilo.']);
            }

            return;
        }

        $paginated = in_array($field, ['header', 'footer'], true);
        if (! is_string($value) || mb_strlen($value) > ($paginated ? 180 : 2000)) {
            throw ValidationException::withMessages([$error => 'El encabezado y el pie admiten hasta 180 caracteres cada uno.']);
        }
        $allowed = $paginated ? [...self::FIELDS, '{{pagina.actual}}', '{{pagina.total}}'] : self::FIELDS;
        $plain = str_replace($allowed, '', $value);
        if (str_contains($plain, '{{') || str_contains($plain, '}}') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', $value)) {
            throw ValidationException::withMessages([$error => 'Utiliza los campos disponibles para esta zona de la plantilla.']);
        }
    }
}
