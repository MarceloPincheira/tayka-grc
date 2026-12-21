<?php

namespace App\Diligence\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class DeliveryProfile extends Model
{
    protected $table = 'diligence_profiles';

    protected $hidden = ['redactions'];

    /** @return Builder<self> */
    public static function forQuestionnaire(Questionnaire $item): Builder
    {
        return self::query()
            ->where('company_id', $item->company_id)
            ->where('recipient', $item->recipient);
    }
}
