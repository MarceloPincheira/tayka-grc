<?php

namespace App\Diligence\Models;

use Illuminate\Database\Eloquent\Model;

final class DeliveryPackage extends Model
{
    protected $table = 'diligence_packages';

    protected $hidden = ['object_key', 'sha256', 'versions', 'answer_ids'];

    public $timestamps = false;
}
