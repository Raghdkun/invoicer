<?php

namespace App\Models;

use Database\Factories\PortalAccessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'team_id',
    'subject_type',
    'subject_id',
    'action',
    'ip_address',
    'user_agent',
    'accessed_at',
])]
class PortalAccess extends Model
{
    /** @use HasFactory<PortalAccessFactory> */
    use HasFactory;

    protected $table = 'portal_accesses';

    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
