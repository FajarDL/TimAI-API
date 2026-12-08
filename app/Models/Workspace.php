<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'owner_name',
        'description',
    ];

    /**
     * Get all AI agents registered in this workspace.
     */
    public function aiAgents(): HasMany
    {
        return $this->hasMany(AiAgent::class);
    }
}
