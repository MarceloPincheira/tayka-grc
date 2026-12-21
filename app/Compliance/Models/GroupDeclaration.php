<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class GroupDeclaration extends Model
{
    protected $table = 'sgsi_declarations';

    public $timestamps = false;

    /** @return HasMany<GroupDeclarationCompany, $this> */
    public function companies(): HasMany
    {
        return $this->hasMany(GroupDeclarationCompany::class, 'declaration_id')->orderBy('company_id');
    }
}
