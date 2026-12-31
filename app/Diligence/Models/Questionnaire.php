<?php

namespace App\Diligence\Models;

use App\Identity\Models\Position;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** @property Carbon|null $reviewed_at */
final class Questionnaire extends Model
{
    protected $table = 'diligence_questionnaires';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function accessible(User $user, string $action = 'view', ?string $code = null): bool
    {
        return $user->allows($action, 'diligence', $this->id, $this->company_id, $code);
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function canReceive(User $user, bool $forQuestion): bool
    {
        return $this->accessible($user) && (! $forQuestion || $this->accessible($user, 'update', 'diligence.answer'));
    }

    public function assignedTo(User $user, int $area, ?int $position): bool
    {
        return $position !== null && $this->canReceive($user, true)
            && Position::assignmentsFor($user)->where([
                'a.company_id' => $this->company_id, 'a.area_id' => $area, 'a.position_id' => $position,
            ])->exists();
    }

    public function canAnswer(User $user, Answer $answer): bool
    {
        return $answer->questionnaire_id === $this->id && ($this->accessible($user, 'manage')
            || ($answer->area_id && $this->assignedTo($user, $answer->area_id, $answer->owner_position_id)));
    }
}
