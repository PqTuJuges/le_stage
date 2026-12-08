<?php

namespace App\Http\Requests\Journal;

use App\Enums\AgreementStatus;
use App\Enums\Location;
use App\Models\Internship;
use App\Models\JournalEntry;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Encodage d'une journée de stage.
 *
 * - Autorisation : seul l'étudiant titulaire du stage (403 sinon).
 * - R1 : la convention de stage doit être signée.
 * - R2 : la journée doit se situer dans la période du stage (bornes incluses).
 * - R3 : une seule entrée par jour et par stage.
 */
class StoreJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [JournalEntry::class, $this->internship()]) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $internship = $this->internship();

        return [
            'worked_on' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                // R2 : dans la période du stage
                'after_or_equal:'.$internship->starts_on->toDateString(),
                'before_or_equal:'.$internship->ends_on->toDateString(),
                // R3 : une seule entrée par jour
                function (string $attribute, mixed $value, Closure $fail) use ($internship): void {
                    if ($internship->entries()->whereDate('worked_on', $value)->exists()) {
                        $fail('Une journée a déjà été encodée pour cette date.');
                    }
                },
            ],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'location' => ['required', Rule::enum(Location::class)],
            'tasks' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
                        // R1 : la convention doit être signée, sauf si l'étudiant travaille déjà dans l'entreprise
            function (Validator $validator): void {
                if (! $this->internship()->canLogHours()) {
                    $validator->errors()->add(
                        'agreement',
                        'La convention de stage doit être signée par un superviseur avant d\'encoder des heures.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $internship = $this->internship();
        $periode = 'du '.$internship->starts_on->format('d/m/Y').' au '.$internship->ends_on->format('d/m/Y');

        return [
            'worked_on.after_or_equal' => "La date doit se situer dans la période du stage ($periode).",
            'worked_on.before_or_equal' => "La date doit se situer dans la période du stage ($periode).",
            'worked_on.date_format' => 'La date doit être au format AAAA-MM-JJ.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'worked_on' => 'date',
            'hours' => 'nombre d\'heures',
            'location' => 'lieu',
            'tasks' => 'tâches',
        ];
    }

    private function internship(): Internship
    {
        $internship = $this->route('internship');

        assert($internship instanceof Internship);

        return $internship;
    }
}
