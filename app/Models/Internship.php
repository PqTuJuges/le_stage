<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use Carbon\Carbon;
use Database\Factories\InternshipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property bool $already_employed
 * @property AgreementStatus $agreement_status
 * @property Carbon|null $agreement_signed_at
 */
#[Fillable([
    'user_id',
    'company_name',
    'company_number',
    'mentor_name',
    'mentor_email',
    'mentor_phone',
    'starts_on',
    'ends_on',
    'already_employed',
    'agreement_status',
    'agreement_signed_at',
    'agreement_file',
])]
class Internship extends Model
{
    /** @use HasFactory<InternshipFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'already_employed' => 'boolean',
            'agreement_status' => AgreementStatus::class,
            'agreement_signed_at' => 'date',
        ];
    }

    /**
     * Le stagiaire (rôle « intern » dans le diagramme).
     *
     * @return BelongsTo<User, $this>
     */
    public function intern(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Les journées encodées (rôle « entries »).
     *
     * @return HasMany<JournalEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    /** R1 : on encode si la convention est signée, ou si l'étudiant travaille déjà dans l'entreprise. */
    public function canLogHours(): bool
    {
        return $this->agreement_status === AgreementStatus::Signed || $this->already_employed;
    }

    /**
     * Résumé envoyé au front.
     *
     * @return array<string, mixed>
     */
    public function toSummary(): array
    {
        return [
            'id' => $this->id,
            'companyName' => $this->company_name,
            'startsOn' => $this->starts_on->toDateString(),
            'endsOn' => $this->ends_on->toDateString(),
            'agreementSigned' => $this->agreement_status === AgreementStatus::Signed,
            'canLogHours' => $this->canLogHours(),
        ];
    }
}
