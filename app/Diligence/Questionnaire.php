<?php

namespace App\Diligence;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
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

    public function accessible(User $user, string $action = 'view'): bool
    {
        return $user->allows($action, 'diligence', $this->id, $this->company_id);
    }
}
