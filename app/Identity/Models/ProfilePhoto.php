<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $version
 * @property string $jpeg
 */
#[Hidden(['jpeg'])]
final class ProfilePhoto extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;
}
