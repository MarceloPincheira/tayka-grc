<?php

namespace App\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @phpstan-import-type Layout from \App\Compliance\Services\DocumentSections
 * @phpstan-import-type EditorNode from \App\Compliance\Services\RichDocument
 *
 * @phpstan-type Template array{
 *     id: int, revision_id: int, revision: int, name: string, kind: string,
 *     layout: Layout, body: EditorNode, author: ?string, created_at: string
 * }
 *
 * @property Layout $layout
 * @property EditorNode $body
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

    /** @return Template */
    public function present(): array
    {
        return [
            'id' => $this->template_id, 'revision_id' => $this->id, 'revision' => $this->revision,
            'name' => $this->name, 'kind' => $this->kind, 'layout' => $this->layout, 'body' => $this->body,
            'author' => $this->author?->name, 'created_at' => $this->created_at,
        ];
    }
}
