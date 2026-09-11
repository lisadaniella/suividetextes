<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EtapeCircuitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $stepRouteValue = $this->route('etapes_circuit') ?? $this->route('id');
        $stepId = is_object($stepRouteValue) ? ($stepRouteValue->id ?? null) : $stepRouteValue;
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        $requiredOrSometimes = function (string $rule) use ($isUpdate): array {
            $prefix = $isUpdate ? ['sometimes'] : ['required'];
            return [...$prefix, ...explode('|', $rule)];
        };

        $circuitIdFromRoute = $this->route('circuit') ?? $this->route('circuit_id');
        $circuitId = $this->input('circuit_id') ?? $this->input('circuitId');

        if (! $circuitId && is_object($circuitIdFromRoute)) {
            $circuitId = $circuitIdFromRoute->id ?? null;
        }

        if (! $circuitId && ! is_object($circuitIdFromRoute)) {
            $circuitId = $circuitIdFromRoute;
        }

        if (! $circuitId && $stepId) {
            $circuitId = optional(\App\Models\EtapeCircuit::find($stepId))->circuit_id;
        }

        $uniqueOrderRule = Rule::unique('etapes_circuits', 'ordre')
            ->where(function ($query) use ($circuitId) {
                if ($circuitId) {
                    $query->where('circuit_id', $circuitId);
                }

                return $query;
            });

        if (! is_null($stepId)) {
            $uniqueOrderRule->ignore($stepId, 'id');
        }

        $orderRules = [...$requiredOrSometimes('integer|min:1')];

        if ($this->isMethod('post')) {
            $orderRules[] = $uniqueOrderRule;
        }

        $newOrderRules = ['sometimes', 'integer', 'min:1'];
        if ($circuitId) {
            $maxSteps = \App\Models\EtapeCircuit::where('circuit_id', $circuitId)->count();
            if ($maxSteps > 0) {
                $newOrderRules[] = 'max:' . $maxSteps;
            }
        }

        return [
            'circuit_id' => $requiredOrSometimes('integer|exists:circuits,id'),
            'ordre' => $orderRules,
            'nouvelOrdre' => $newOrderRules,
            'nom' => $requiredOrSometimes('string|max:255'),
            'description' => 'nullable|string',
            'institution_id' => $requiredOrSometimes('integer|exists:institutions,id'),
            'obligatoire' => 'sometimes|boolean',
            'peut_retourner' => 'sometimes|boolean',
        ];
    }
}
