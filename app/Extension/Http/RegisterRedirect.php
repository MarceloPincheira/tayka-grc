<?php

namespace App\Extension\Http;

use App\Extension\Data\ExtensionFiltersData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class RegisterRedirect
{
    public static function saved(Request $request, string $path, int $id, ?int $case = null): RedirectResponse
    {
        $page = self::sourcePage($request, $path, $id);
        $query = http_build_query(['page' => $page, 'id' => $id, 'case' => $case]);

        return redirect("$path?$query")->with('success', 'Registro guardado.');
    }

    private static function sourcePage(Request $request, string $path, int $id): ?int
    {
        $source = (string) $request->headers->get('referer');
        if (! str_starts_with($source, url($path).'?') && ! str_starts_with($source, $path.'?')) {
            return null;
        }

        parse_str((string) parse_url($source, PHP_URL_QUERY), $query);
        try {
            $filters = ExtensionFiltersData::validateAndCreate($query);
        } catch (ValidationException) {
            return null;
        }

        return $filters->id === $id ? $filters->page : null;
    }
}
