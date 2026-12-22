<?php

namespace App\Review\Models;

use App\Support\Services\Audit;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

final class ReviewFile extends Model
{
    public $timestamps = false;

    protected $hidden = ['content'];

    protected function casts(): array
    {
        return ['content' => 'encrypted'];
    }

    public function verified(): string
    {
        try {
            $bytes = $this->content;
            if (hash_equals($this->sha256, hash('sha256', $bytes))) {
                return $bytes;
            }
        } catch (DecryptException) {
        }
        Audit::record('review.damaged', 'review_file', $this->id);
        abort(409, 'No se pudo comprobar la integridad del original.');
    }
}
