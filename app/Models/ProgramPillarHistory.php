<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramPillarHistory extends Model
{
    protected $fillable = [
        'program_id',
        'from_pillar_id',
        'to_pillar_id',
        'changed_by',
        'reason',
    ];

    public function fromPillar(): BelongsTo
    {
        return $this->belongsTo(Pillar::class, 'from_pillar_id');
    }

    public function toPillar(): BelongsTo
    {
        return $this->belongsTo(Pillar::class, 'to_pillar_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
