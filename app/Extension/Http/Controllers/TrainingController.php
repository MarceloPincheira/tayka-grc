<?php

namespace App\Extension\Http\Controllers;

use App\Extension\Actions\Training;
use App\Extension\Data\AttemptData;
use App\Extension\Data\AttendanceData;
use App\Extension\Data\CampaignData;
use App\Extension\Data\MaterialData;
use App\Extension\Data\QuizAnswersData;
use App\Extension\Data\TrainingFiltersData;
use App\Extension\Data\VersionData;
use App\Extension\Queries\TrainingQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class TrainingController
{
    public function index(Request $request, TrainingQuery $query): \Inertia\Response
    {
        $filters = TrainingFiltersData::validateAndCreate($request->query());

        return Inertia::render('Extension/Training', $query->page($request->user(), $filters));
    }

    public function create(Request $request, Training $action): RedirectResponse
    {
        $id = $action->create($request->user(), CampaignData::validateAndCreate($request->all()));

        return redirect("/capacitacion?id=$id")->with('success', 'Registro guardado.');
    }

    public function material(Request $request, Training $action, int $id): RedirectResponse
    {
        $action->material($request->user(), $id, MaterialData::validateAndCreate($request->all()));

        return $this->toCourse($request, $id)->with('success', 'Registro guardado.');
    }

    public function presentation(Request $request, Training $action, int $id, int $version): Response
    {
        return $action->presentation($request->user(), $id, $version);
    }

    public function answer(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $action->answer($request->user(), $id, $item, QuizAnswersData::validateAndCreate($request->all()));

        return $this->toCourse($request, $id)->with('success', 'Respuestas guardadas. Consulta tu resultado en Mi evaluación.');
    }

    public function sync(Request $request, Training $action, int $id): RedirectResponse
    {
        $version = VersionData::validateAndCreate($request->all());
        $count = $action->sync($request->user(), $id, $version->version);

        return $this->toCourse($request, $id)->with('success', $count ? "Nuevas inscripciones · $count" : 'La nómina ya está al día.');
    }

    public function read(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $version = VersionData::validateAndCreate($request->all());
        $action->read($request->user(), $id, $item, $version->version);

        return $this->toCourse($request, $id)->with('success', 'Registro guardado.');
    }

    public function attendance(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $action->attendance($request->user(), $id, $item, AttendanceData::validateAndCreate($request->all()));

        return $this->toCourse($request, $id)->with('success', 'Registro guardado.');
    }

    public function attempt(Request $request, Training $action, int $id, int $item): RedirectResponse
    {
        $action->attempt($request->user(), $id, $item, AttemptData::validateAndCreate($request->all()));

        return $this->toCourse($request, $id)->with('success', 'Registro guardado.');
    }

    public function proof(Request $request, Training $action, int $id, int $item): Response
    {
        return $action->proof($request->user(), $id, $item);
    }

    public function attemptProof(Request $request, Training $action, int $id, int $item, int $event): Response
    {
        return $action->proof($request->user(), $id, $item, $event);
    }

    private function toCourse(Request $request, int $id): RedirectResponse
    {
        $fallback = "/capacitacion?id=$id";
        $source = (string) $request->headers->get('referer');
        if (! str_starts_with($source, url('/capacitacion').'?') && ! str_starts_with($source, '/capacitacion?')) {
            return redirect($fallback);
        }

        parse_str((string) parse_url($source, PHP_URL_QUERY), $query);
        try {
            $filters = TrainingFiltersData::validateAndCreate($query);
        } catch (ValidationException) {
            return redirect($fallback);
        }
        if ($filters->id !== $id) {
            return redirect($fallback);
        }

        return redirect('/capacitacion?'.http_build_query([
            'q' => $filters->q, 'company' => $filters->company, 'year' => $filters->year,
            'scope' => $filters->scope === 'mine' ? 'mine' : null, 'page' => $filters->page, 'id' => $id,
        ]));
    }
}
