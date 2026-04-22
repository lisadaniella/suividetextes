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
        $stepId = $this->route('etapes_circuit') ?? $this->route('id');
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        $requiredOrSometimes = static fn (string $rule): string => $isUpdate ? "sometimes|{$rule}" : "required|{$rule}";

        return [
            'circuit_id' => $requiredOrSometimes('integer|exists:circuits,id'),
            'ordre' => [
                $requiredOrSometimes('integer|min:1'),
                Rule::unique('etapes_circuits', 'ordre')
                    ->where(function ($query) {
                        $circuitId = $this->input('circuit_id');
                        if (! $circuitId) {
                            $routeId = $this->route('etapes_circuit') ?? $this->route('id');
                            if ($routeId) {
                                $circuitId = optional(\App\Models\EtapeCircuit::find($routeId))->circuit_id;
                            }
                        }

                        if ($circuitId) {
                            $query->where('circuit_id', $circuitId);
                        }

                        return $query;
                    })
                    ->ignore($stepId),
            ],
            'nom' => $requiredOrSometimes('string|max:255'),
            'description' => 'nullable|string',
            'institution_id' => $requiredOrSometimes('integer|exists:institutions,id'),
            'obligatoire' => 'sometimes|boolean',
            'peut_retourner' => 'sometimes|boolean',
        ];
    }
}
