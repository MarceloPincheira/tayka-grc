<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Model;

final class Company extends Model
{
    protected $fillable = ['name', 'country'];
}
