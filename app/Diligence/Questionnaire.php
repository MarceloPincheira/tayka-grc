<?php

namespace App\Diligence;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** @property Carbon|null $reviewed_at */
final class Questionnaire extends Model
{
    protected $table = 'diligence_questionnaires';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function accessible(User $user, string $action = 'view'): bool
    {
        return $user->allows($action, 'diligence', $this->id, $this->company_id);
    }

    public function assignedTo(User $user, int $area): bool
    {
        return $user->person_id !== null && $this->accessible($user) && $this->accessible($user, 'update')
            && DB::table('assignments')->where(['person_id' => $user->person_id, 'company_id' => $this->company_id, 'area_id' => $area])
                ->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->exists();
    }

    public function canAnswer(User $user, Answer $answer): bool
    {
        return $answer->questionnaire_id === $this->id && ($this->accessible($user, 'manage')
            || ($answer->owner_id === $user->id && $answer->area_id && $this->assignedTo($user, $answer->area_id)));
    }
}
