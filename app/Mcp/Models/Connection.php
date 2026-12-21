<?php

namespace App\Mcp\Models;

use App\Mcp\Services\Connector;
use Illuminate\Database\Eloquent\Model;

/** @property list<string> $categories */
final class Connection extends Model
{
    protected $table = 'mcp_connections';

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'session_version' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public function allowedCategories(): array
    {
        return array_values(array_intersect($this->categories, Connector::categories()));
    }
}
