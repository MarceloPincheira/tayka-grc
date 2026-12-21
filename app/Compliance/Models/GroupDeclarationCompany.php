<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

final class GroupDeclarationCompany extends Model
{
    protected $table = 'sgsi_declaration_companies';

    public $timestamps = false;

    public $incrementing = false;
}
