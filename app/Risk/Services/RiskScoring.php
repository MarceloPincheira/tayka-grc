<?php

namespace App\Risk\Services;

use App\Risk\Data\AssessmentData;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type Factors array<string, int|string>
 * @phpstan-type Score array{scale: int, likelihood: int, impact: int, score: int|float, factors: Factors|null}
 */
final class RiskScoring
{
    private const DIMENSIONS = ['confidentiality', 'integrity', 'availability'];

    private const QUESTIONS = ['exposure', 'frequent', 'participation', 'incidents'];

    private const PROTECTION = ['application', 'monitoring', 'responsibility', 'prevention', 'documentation'];

    private const MULTIPLIERS = [
        'specific' => [1 => 1, 0.8, 0.6, 0.4, 0.2],
        'general' => [1 => 1, 0.95, 0.90, 0.85, 0.80],
    ];

    /**
     * @param  Factors  $base
     * @return Score
     */
    public static function calculate(string $method, AssessmentData $data, array $base): array
    {
        if ($method === 'simple') {
            if ($data->factors !== null) {
                throw ValidationException::withMessages(['factors' => 'La evaluación simple requiere escala, probabilidad e impacto.']);
            }

            return [
                'scale' => $data->scale, 'likelihood' => $data->likelihood, 'impact' => $data->impact,
                'score' => $data->likelihood * $data->impact, 'factors' => null,
            ];
        }

        return match ($method) {
            'asset' => self::asset($data, $base),
            'process' => self::process($data, $base),
            default => throw ValidationException::withMessages(['method' => 'El escenario no tiene un método válido.']),
        };
    }

    /**
     * @param  Factors  $base
     * @return Score
     */
    private static function asset(AssessmentData $data, array $base): array
    {
        $rules = $base ? [] : array_fill_keys(self::DIMENSIONS, 'numeric|integer|between:1,5');
        $rules += array_fill_keys(['threat', 'vulnerability'], 'numeric|integer|between:1,4');
        $factors = self::validateFactors($data, $rules) + $base;
        $value = ($factors['confidentiality'] + $factors['integrity'] + $factors['availability']) / 3;

        return [
            'scale' => 4, 'likelihood' => $factors['threat'], 'impact' => $factors['vulnerability'],
            'score' => round($value * $factors['threat'] * $factors['vulnerability'], 2), 'factors' => $factors,
        ];
    }

    /**
     * @param  Factors  $base
     * @return Score
     */
    private static function process(AssessmentData $data, array $base): array
    {
        $multiplier = 1;
        if ($base) {
            $controlled = ($data->factors['control_type'] ?? null) !== 'none';
            $rules = ['control_type' => 'string|in:none,specific,general'];
            if ($controlled) {
                $rules += array_fill_keys(self::PROTECTION, 'numeric|integer|between:1,5');
            }
            $factors = self::validateFactors($data, $rules) + $base;
            if ($controlled !== (bool) $data->controls) {
                throw ValidationException::withMessages(['controls' => 'Los controles elegidos deben coincidir con el tipo de protección.']);
            }
            if ($controlled) {
                $ratings = array_intersect_key($factors, array_flip(self::PROTECTION));
                $grade = (int) round(array_sum($ratings) / count($ratings));
                $multiplier = self::MULTIPLIERS[$factors['control_type']][$grade];
            }
        } else {
            $factors = self::validateFactors($data, array_fill_keys(self::QUESTIONS, 'numeric|integer|between:0,1')
                + ['severity' => 'numeric|integer|between:1,5']);
        }
        $likelihood = 1 + array_sum(array_intersect_key($factors, array_flip(self::QUESTIONS)));

        return [
            'scale' => 5, 'likelihood' => $likelihood, 'impact' => $factors['severity'],
            'score' => round($likelihood * $factors['severity'] * $multiplier, 2), 'factors' => $factors,
        ];
    }

    /**
     * @param  array<string, string>  $fields
     * @return Factors
     */
    private static function validateFactors(AssessmentData $data, array $fields): array
    {
        $rules = ['factors' => 'required|array:'.implode(',', array_keys($fields))];
        foreach ($fields as $field => $rule) {
            $rules["factors.$field"] = "bail|required|$rule";
        }
        $validated = validator(['factors' => $data->factors], $rules, [
            'factors.required' => 'Indica los factores de este método.',
            'factors.array' => 'Los factores no corresponden al método o al tipo de evaluación.',
            'factors.*.required' => 'Completa todos los factores de esta evaluación.',
            'factors.*.*' => 'Revisa los valores de los factores de esta evaluación.',
        ])->validate();
        $factors = $validated['factors'];
        foreach ($factors as $key => $value) {
            if ($key !== 'control_type') {
                $factors[$key] = (int) $value;
            }
        }

        return $factors;
    }
}
