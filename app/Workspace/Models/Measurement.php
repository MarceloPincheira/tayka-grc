<?php

namespace App\Workspace\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'period', 'value'])]
final class Measurement extends Model {}
