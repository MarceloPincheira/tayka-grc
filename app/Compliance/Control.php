<?php

namespace App\Compliance;

use Illuminate\Database\Eloquent\Model;

final class Control extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];
}
