<?php

namespace App\Workspace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property array{q:string, company:?int, semantic:bool} $criteria
 * @property array<int, int> $reference
 * @property Carbon $created_at
 */
final class SavedEvidenceSearch extends Model
{
    protected $fillable = ['user_id', 'criteria', 'reference'];

    protected $hidden = ['criteria', 'reference'];

    protected $casts = ['criteria' => 'encrypted:array', 'reference' => 'encrypted:array'];

    /** @return Builder<self> */
    public static function owned(User $actor): Builder
    {
        return self::query()->where('user_id', $actor->id);
    }

    /** @return array{id:int, q:string, company:?int, created:string} */
    public function summary(): array
    {
        $criteria = $this->criteria;

        return [
            'id' => $this->id, 'q' => $criteria['q'], 'company' => $criteria['company'],
            'created' => $this->created_at->format('d/m/Y H:i'),
        ];
    }
}
