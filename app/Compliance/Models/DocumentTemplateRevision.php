<?php

namespace App\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string,mixed> $layout
 * @property array<string,mixed> $body
 */
final class DocumentTemplateRevision extends Model
{
    public $timestamps = false;

    protected $hidden = ['body', 'layout'];

    protected function casts(): array
    {
        return ['body' => 'encrypted:array', 'layout' => 'encrypted:array'];
    }

    /** @return Builder<self> */
    public static function current(): Builder
    {
        $latest = self::query()->selectRaw('max(id)')->groupBy('template_id');

        return self::query()->whereIn('template_id', DocumentTemplate::query()->select('id'))
            ->whereIn('id', $latest);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function present(): array
    {
        return [
            'id' => $this->template_id, 'revision_id' => $this->id, 'revision' => $this->revision,
            'name' => $this->name, 'kind' => $this->kind, 'layout' => $this->layout, 'body' => $this->body,
            'author' => $this->author?->name, 'created_at' => $this->created_at,
        ];
    }
}
